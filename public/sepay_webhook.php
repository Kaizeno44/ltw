<?php
declare(strict_types=1);

/**
 * WEBHOOK NHẬN BIẾN ĐỘNG SỐ DƯ TỰ ĐỘNG TỪ SEPAY
 * Cấu hình trên SePay -> Tích hợp WebHooks:
 *   URL: https://<link-cloudflare-cua-ban>/sepay_webhook.php
 *   Kiểu xác thực: API Key -> nhập giống 'webhook_api_key' trong sepay_config.php
 */
require_once dirname(__DIR__) . '/config/connect.php';
$sepay = require dirname(__DIR__) . '/config/sepay_config.php';

header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input') ?: '';
$logFile = BASE_PATH . '/sepay_webhook.log';
$writeLog = function (string $status, string $msg) use ($logFile, $rawBody): void {
    $line = '[' . date('Y-m-d H:i:s') . "] {$status} | {$msg} | BODY: {$rawBody}\n";
    @file_put_contents($logFile, $line, FILE_APPEND);
};
$writeLog('HIT', 'Method=' . ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN'));

// 1. Kiểm tra xác thực API Key từ SePay (Header: Authorization: Apikey <KEY>)
$authHeader = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? (function_exists('getallheaders') ? (getallheaders()['Authorization'] ?? getallheaders()['authorization'] ?? '') : '');

$expectedKey = (string)($sepay['webhook_api_key'] ?? '');
if ($expectedKey !== '') {
    $providedKey = preg_replace('/^Apikey\s+/i', '', trim((string)$authHeader));
    if (!hash_equals($expectedKey, $providedKey)) {
        $writeLog('401', 'Invalid API Key (got header: ' . $authHeader . ')');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid API Key']);
        exit;
    }
}

// 2. Đọc payload JSON do SePay gửi sang
$data = json_decode($rawBody, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

// Chỉ xử lý giao dịch tiền vào (transferType = 'in')
if (($data['transferType'] ?? '') !== 'in') {
    echo json_encode(['success' => true, 'message' => 'Ignored outgoing transfer']);
    exit;
}

$amount  = (float)($data['transferAmount'] ?? 0);
$content = (string)($data['content'] ?? ($data['description'] ?? ''));

// 3. Tách mã đơn hàng từ nội dung chuyển khoản (VD: "SHOPCAULONGDH12" hoặc "DH12")
if (!preg_match('/(?:SHOPCAULONG\s*)?DH\s*(\d+)/i', $content, $matches)) {
    echo json_encode(['success' => true, 'message' => 'No order code found in transfer content']);
    exit;
}

$orderId = (int)$matches[1];

// 4. Tìm đơn hàng trong MySQL và đối soát số tiền
$stmt = $pdo->prepare('SELECT id, final_total, payment_status, status, note FROM orders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['success' => true, 'message' => 'Order not found: #' . $orderId]);
    exit;
}

if ($order['payment_status'] === 'Đã thanh toán') {
    echo json_encode(['success' => true, 'message' => 'Order already paid']);
    exit;
}

$requiredAmount = (float)$order['final_total'];
if ($amount + 0.01 < $requiredAmount) {
    // Ghi chú nếu khách chuyển thiếu tiền
    $shortNote = trim((string)$order['note'] . ' | [SePay nhận thiếu: ' . number_format($amount, 0, ',', '.') . 'đ]');
    $pdo->prepare('UPDATE orders SET note = :nt WHERE id = :id')->execute([':nt' => $shortNote, ':id' => $orderId]);
    echo json_encode(['success' => true, 'message' => 'Amount less than order total']);
    exit;
}

// 5. Cập nhật tự động sang "Đã thanh toán" & "Đang xử lý"
$refCode  = (string)($data['referenceCode'] ?? ($data['id'] ?? ''));
$paidNote = trim((string)$order['note']);
$stamp    = '[SePay tự động xác nhận Đã thanh toán ' . number_format($amount, 0, ',', '.') . 'đ lúc ' . date('H:i d/m/Y') . ($refCode !== '' ? " - Ref: {$refCode}" : '') . ']';
$newNote  = $paidNote === '' ? $stamp : ($paidNote . ' | ' . $stamp);

$newStatus = $order['status'] === 'Chờ xử lý' ? 'Đang xử lý' : $order['status'];

$upd = $pdo->prepare('UPDATE orders SET payment_status = "Đã thanh toán", status = :st, note = :nt WHERE id = :id');
$upd->execute([
    ':st' => $newStatus,
    ':nt' => $newNote,
    ':id' => $orderId,
]);

// Đẩy sự kiện thanh toán thành công sang RabbitMQ để worker.php xử lý bất đồng bộ
$mq = new RabbitMQClient();
$mq->publish('shopcaulong_payments', [
    'event'    => 'sepay_paid',
    'order_id' => $orderId,
    'amount'   => $amount,
    'ref_code' => $refCode,
    'paid_at'  => date('Y-m-d H:i:s'),
]);

$writeLog('200_PAID', 'Order #' . $orderId . ' updated to Da thanh toan');
echo json_encode([
    'success'  => true,
    'message'  => 'Order #' . $orderId . ' marked as paid',
    'order_id' => $orderId,
]);

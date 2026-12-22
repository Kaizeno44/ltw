<?php
declare(strict_types=1);

/**
 * RabbitMQ Background Worker — Shop Cầu Lông
 * Chạy trong Terminal: C:\xampp\php\php.exe worker.php
 * Lắng nghe hàng đợi `shopcaulong_orders` & `shopcaulong_payments` để xử lý bất đồng bộ.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Worker chi duoc phep chay bang dong lenh CLI.');
}

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/classes/SmtpMailer.php';

$mq      = new RabbitMQClient();
$mailer  = new SmtpMailer();
$logFile = __DIR__ . '/queue_worker.log';

echo "============================================================\n";
echo "  SHOP CAU LONG - RABBITMQ BACKGROUND WORKER\n";
echo "  Queues: shopcaulong_orders, shopcaulong_payments\n";
echo "  Email SMTP: " . ($mailer->isConfigured() ? "DA CAU HINH (Gui Gmail THAT)" : "CHUA CAU HINH (Chi mo phong log - Dien SMTP_USER/SMTP_PASS trong .env)") . "\n";
echo "  Nhan Ctrl + C de dung worker.\n";
echo "============================================================\n";

if (!$mq->isConnected()) {
    echo "[CANH BAO] Chua ket noi duoc RabbitMQ (http://127.0.0.1:15672).\n";
    echo "Hay chay: docker compose up -d\n";
    exit(1);
}

$mq->declareQueue('shopcaulong_orders');
$mq->declareQueue('shopcaulong_payments');
echo "[OK] Da ket noi RabbitMQ thanh cong! Dang cho tin nhan...\n\n";

while (true) {
    // 1. Xử lý hàng đợi đơn hàng mới (gửi email xác nhận + mã Seri bảo hành)
    $orderEvent = $mq->consumeOne('shopcaulong_orders');
    if ($orderEvent !== null) {
        $ts      = date('Y-m-d H:i:s');
        $orderId = (int)($orderEvent['order_id'] ?? 0);
        $email   = (string)($orderEvent['email'] ?? '');
        $name    = (string)($orderEvent['full_name'] ?? '');
        $total   = vnd($orderEvent['total'] ?? 0);
        $method  = (string)($orderEvent['payment_method'] ?? 'COD');
        $serials = $orderEvent['serials'] ?? [];

        $line = "[{$ts}] [ORDER_CREATED] Don #{$orderId} | Khach: {$name} ({$email}) | Tong: {$total} | So ma Seri BH: " . count($serials);
        echo $line . "\n";

        if ($mailer->isConfigured() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $rowsHtml = '';
            foreach ($serials as $s) {
                $rowsHtml .= '<tr>'
                    . '<td style="padding:8px;border:1px solid #e4e2da;">' . e((string)($s['name'] ?? '')) . '</td>'
                    . '<td style="padding:8px;border:1px solid #e4e2da;font-family:monospace;font-weight:700;">' . e((string)($s['serial'] ?? '')) . '</td>'
                    . '<td style="padding:8px;border:1px solid #e4e2da;">' . e((string)($s['expire'] ?? '')) . '</td>'
                    . '</tr>';
            }

            $html = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:620px;margin:0 auto;border:1px solid #e4e2da;border-radius:8px;overflow:hidden;">'
                . '<div style="background:#0b1f3a;color:#fff;padding:18px 24px;border-bottom:4px solid #d62828;">'
                . '<h2 style="margin:0;">SHOP CẦU LÔNG — XÁC NHẬN ĐƠN HÀNG #' . $orderId . '</h2>'
                . '</div>'
                . '<div style="padding:20px 24px;color:#18181b;line-height:1.6;">'
                . '<p>Xin chào <strong>' . e($name) . '</strong>,</p>'
                . '<p>Cảm ơn bạn đã đặt hàng tại <strong>Shop Cầu Lông</strong>. Đơn hàng của bạn đã được ghi nhận thành công:</p>'
                . '<p><strong>Mã đơn hàng:</strong> #' . $orderId . '<br>'
                . '<strong>Phương thức thanh toán:</strong> ' . e($method === 'Bank' ? 'Chuyển khoản QR tự động (SePay)' : 'Thanh toán khi nhận hàng (COD)') . '<br>'
                . '<strong>Tổng thanh toán:</strong> <span style="color:#d62828;font-weight:700;font-size:16px;">' . e($total) . '</span></p>'
                . '<h3 style="color:#0b1f3a;margin-top:18px;">Mã Seri bảo hành điện tử (12 tháng):</h3>'
                . '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
                . '<thead><tr style="background:#efede6;"><th style="padding:8px;border:1px solid #e4e2da;text-align:left;">Sản phẩm</th><th style="padding:8px;border:1px solid #e4e2da;text-align:left;">Mã Seri</th><th style="padding:8px;border:1px solid #e4e2da;text-align:left;">Hạn BH</th></tr></thead>'
                . '<tbody>' . $rowsHtml . '</tbody></table>'
                . '<p style="margin-top:18px;font-size:13px;color:#52525b;">Hotline hỗ trợ: 0925 931 331 | 0925 931 332</p>'
                . '</div></div>';

            $res = $mailer->sendHtml($email, "[Shop Cầu Lông] Xác nhận đơn hàng #{$orderId} & Mã bảo hành điện tử", $html);
            if ($res['ok']) {
                echo "   -> [SMTP OK] Da gui email HTML THAT toi {$email}!\n";
                $line .= ' | SMTP_SENT';
            } else {
                echo "   -> [SMTP LOI] " . $res['error'] . "\n";
                $line .= ' | SMTP_ERR: ' . $res['error'];
            }
        } else {
            echo "   -> [MO PHONG] Chua dien SMTP_USER/SMTP_PASS trong .env nen chi ghi log.\n";
        }

        file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND);
    }

    // 2. Xử lý hàng đợi thanh toán SePay
    $payEvent = $mq->consumeOne('shopcaulong_payments');
    if ($payEvent !== null) {
        $ts      = date('Y-m-d H:i:s');
        $orderId = (int)($payEvent['order_id'] ?? 0);
        $amount  = vnd($payEvent['amount'] ?? 0);
        $line    = "[{$ts}] [SEPAY_PAID] Don #{$orderId} | So tien nhan: {$amount} | Da dong bo hoa don dien tu.";
        echo $line . "\n";
        file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND);
    }

    usleep(500000); // Kiểm tra mỗi 0.5 giây
}

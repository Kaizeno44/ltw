<?php
declare(strict_types=1);

require_once __DIR__ . '/connect.php';

header('Content-Type: application/json; charset=utf-8');

$action = trim((string)($_REQUEST['action'] ?? ''));

// 1. Live Search Suggestions (GET api.php?action=suggestions&q=...)
if ($action === 'suggestions') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kw = '%' . $q . '%';
    $stmt = $pdo->prepare(
        'SELECT id, name, image, price FROM products
         WHERE name LIKE :q1 OR sku LIKE :q2 OR brand LIKE :q3
         ORDER BY id ASC LIMIT 8'
    );
    $stmt->execute([':q1' => $kw, ':q2' => $kw, ':q3' => $kw]);
    $rows = $stmt->fetchAll();

    $items = array_map(fn($r) => [
        'id'         => (int)$r['id'],
        'name'       => $r['name'],
        'image'      => $r['image'],
        'price_text' => vnd($r['price']),
    ], $rows);

    echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Lọc sản phẩm theo tab trên trang chủ không reload (GET api.php?action=products&category=...)
if ($action === 'products') {
    $category = trim((string)($_GET['category'] ?? ''));
    if ($category !== '') {
        $stmt = $pdo->prepare('SELECT id, name, image, price FROM products WHERE category = :cat ORDER BY id DESC LIMIT 8');
        $stmt->execute([':cat' => $category]);
    } else {
        $stmt = $pdo->query('SELECT id, name, image, price FROM products ORDER BY id DESC LIMIT 8');
    }
    $rows = $stmt->fetchAll();

    $items = array_map(fn($r) => [
        'id'         => (int)$r['id'],
        'name'       => $r['name'],
        'image'      => $r['image'],
        'price_text' => vnd($r['price']),
    ], $rows);

    echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. Hủy đơn hàng không tải lại trang (POST api.php?action=cancel_order)
if ($action === 'cancel_order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Mã đơn hàng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, user_id, status, payment_status FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($order['status'] !== 'Chờ xử lý') {
        echo json_encode(['ok' => false, 'message' => 'Chỉ có thể hủy đơn hàng đang ở trạng thái Chờ xử lý.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $newPaymentStatus = $order['payment_status'] === 'Đã thanh toán' ? 'Hoàn tiền' : $order['payment_status'];

    $upd = $pdo->prepare('UPDATE orders SET status = "Hủy", payment_status = :ps WHERE id = :id');
    $upd->execute([':ps' => $newPaymentStatus, ':id' => $orderId]);

    echo json_encode([
        'ok'                 => true,
        'message'            => 'Đã hủy đơn hàng #' . $orderId . ' thành công.',
        'new_status'         => 'Hủy',
        'new_payment_status' => $newPaymentStatus,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 4. Khách báo đã chuyển khoản MoMo (POST api.php?action=confirm_momo)
if ($action === 'confirm_momo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Mã đơn hàng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, note, status FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stamp = '[Khách đã báo chuyển khoản MoMo lúc ' . date('H:i d/m/Y') . ']';
    $newNote = trim((string)$order['note']);
    if (!str_contains($newNote, 'đã báo chuyển khoản MoMo')) {
        $newNote = $newNote === '' ? $stamp : ($newNote . ' | ' . $stamp);
    }

    $newStatus = $order['status'] === 'Chờ xử lý' ? 'Đang xử lý' : $order['status'];
    $upd = $pdo->prepare('UPDATE orders SET status = :st, note = :nt WHERE id = :id');
    $upd->execute([':st' => $newStatus, ':nt' => $newNote, ':id' => $orderId]);

    echo json_encode([
        'ok'      => true,
        'message' => 'Đã ghi nhận thông báo chuyển khoản MoMo cho đơn #' . $orderId . '! Shop sẽ đối soát và xác nhận Đã thanh toán ngay.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 5. Kiểm tra trạng thái thanh toán tự động mỗi 3 giây (GET api.php?action=check_payment&order_id=...)
if ($action === 'check_payment') {
    $orderId = (int)($_GET['order_id'] ?? 0);
    if ($orderId <= 0) {
        echo json_encode(['ok' => false, 'paid' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT status, payment_status FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['ok' => false, 'paid' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok'             => true,
        'paid'           => $order['payment_status'] === 'Đã thanh toán',
        'status'         => $order['status'],
        'payment_status' => $order['payment_status'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Action không hợp lệ.'], JSON_UNESCAPED_UNICODE);

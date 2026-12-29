<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/connect.php';

header('Content-Type: application/json; charset=utf-8');

$action = trim((string)($_REQUEST['action'] ?? ''));

// 1. Live Search Suggestions (GET api.php?action=suggestions&q=...) — Có Redis Cache (TTL 300s)
if ($action === 'suggestions') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        echo json_encode(['ok' => true, 'items' => [], 'cache' => 'BYPASS'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $redis    = RedisCache::instance();
    $cacheKey = 'scl:suggest:' . md5(mb_strtolower($q, 'UTF-8'));
    if ($redis->isConnected()) {
        $cached = $redis->get($cacheKey);
        if ($cached !== null) {
            echo json_encode(['ok' => true, 'items' => json_decode($cached, true), 'cache' => 'REDIS_HIT'], JSON_UNESCAPED_UNICODE);
            exit;
        }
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

    if ($redis->isConnected()) {
        $redis->set($cacheKey, json_encode($items, JSON_UNESCAPED_UNICODE), 300);
    }

    echo json_encode(['ok' => true, 'items' => $items, 'cache' => $redis->isConnected() ? 'REDIS_MISS' : 'MYSQL'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Lọc sản phẩm theo tab trên trang chủ không reload — Có Redis Cache (TTL 300s)
if ($action === 'products') {
    $category = trim((string)($_GET['category'] ?? ''));
    $redis    = RedisCache::instance();
    $cacheKey = 'scl:home_products:' . md5($category);

    if ($redis->isConnected()) {
        $cached = $redis->get($cacheKey);
        if ($cached !== null) {
            echo json_encode(['ok' => true, 'items' => json_decode($cached, true), 'cache' => 'REDIS_HIT'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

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

    if ($redis->isConnected()) {
        $redis->set($cacheKey, json_encode($items, JSON_UNESCAPED_UNICODE), 300);
    }

    echo json_encode(['ok' => true, 'items' => $items, 'cache' => $redis->isConnected() ? 'REDIS_MISS' : 'MYSQL'], JSON_UNESCAPED_UNICODE);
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

// 6. Thêm sản phẩm vào giỏ hàng bằng Fetch API không tải lại trang (POST api.php?action=cart_add)
if ($action === 'cart_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid  = (int)($_POST['product_id'] ?? 0);
    $qty  = max(1, (int)($_POST['quantity'] ?? 1));
    $size = trim((string)($_POST['size'] ?? ''));

    $stmt = $pdo->prepare('SELECT id, name, category, stock FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $pid]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int)$product['stock'] <= 0) {
        echo json_encode(['ok' => false, 'message' => 'Sản phẩm tạm hết hàng.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($size === '') {
        $opts = product_size_options((string)$product['category'])['options'];
        $size = $opts[0] ?? 'Tiêu chuẩn (Free Size)';
    }

    $cartKey = $pid . '::' . $size;
    $existing = $_SESSION['cart'][$cartKey] ?? null;
    $currentQty = is_array($existing) ? (int)($existing['qty'] ?? 0) : 0;

    $_SESSION['cart'][$cartKey] = [
        'product_id' => $pid,
        'size'       => $size,
        'qty'        => min((int)$product['stock'], $currentQty + $qty),
    ];
    $_SESSION['cart_owner'] = current_cart_owner();

    echo json_encode([
        'ok'         => true,
        'message'    => 'Đã thêm "' . $product['name'] . '" (' . $size . ') vào giỏ hàng!',
        'cart_count' => cart_count(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 6b. Cập nhật số lượng giỏ hàng tự động bằng Fetch API khi bấm +/- (POST api.php?action=cart_update)
if ($action === 'cart_update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartKey = trim((string)($_POST['cart_key'] ?? ''));
    $qty     = max(1, (int)($_POST['quantity'] ?? 1));

    if ($cartKey === '' || empty($_SESSION['cart'][$cartKey]) || !is_array($_SESSION['cart'][$cartKey])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Không tìm thấy sản phẩm trong giỏ hàng.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pid = (int)$_SESSION['cart'][$cartKey]['product_id'];
    $st  = $pdo->prepare('SELECT id, price, stock FROM products WHERE id = :id LIMIT 1');
    $st->execute([':id' => $pid]);
    $prod = $st->fetch();

    if (!$prod) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $maxStock = max(1, (int)$prod['stock']);
    $finalQty = min($maxStock, $qty);
    $_SESSION['cart'][$cartKey]['qty'] = $finalQty;

    // Tính lại toàn bộ tạm tính, phí ship và tổng thanh toán
    $ids = array_values(array_unique(array_map(fn($it) => (int)$it['product_id'], $_SESSION['cart'])));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $pSt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($in)");
    $pSt->execute($ids);
    $priceMap = [];
    foreach ($pSt->fetchAll() as $r) {
        $priceMap[(int)$r['id']] = (float)$r['price'];
    }

    $subtotal = 0.0;
    foreach ($_SESSION['cart'] as $entry) {
        $ep = (int)$entry['product_id'];
        if (!isset($priceMap[$ep])) continue;
        $subtotal += $priceMap[$ep] * (int)$entry['qty'];
    }

    $lineTotal  = (float)$prod['price'] * $finalQty;
    $shipping   = ($subtotal === 0.0 || $subtotal <= 2000 || $subtotal >= 2000000) ? 0 : 30000;
    $finalTotal = $subtotal + $shipping;

    echo json_encode([
        'ok'               => true,
        'qty'              => $finalQty,
        'line_text'        => vnd($lineTotal),
        'subtotal_text'    => vnd($subtotal),
        'shipping_text'    => $shipping === 0 ? 'Miễn phí' : vnd($shipping),
        'final_total_text' => vnd($finalTotal),
        'cart_count'       => cart_count(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 7. Thống kê JSON cho biểu đồ Chart.js trên trang Admin (GET api.php?action=admin_stats)
if ($action === 'admin_stats') {
    if (empty($_SESSION['admin'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Doanh thu 7 ngày gần nhất (không tính đơn Hủy)
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $days[$d] = 0;
    }
    $revStmt = $pdo->query(
        "SELECT DATE(order_date) AS d, COALESCE(SUM(final_total), 0) AS total
         FROM orders
         WHERE status <> 'Hủy' AND order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY DATE(order_date)"
    );
    foreach ($revStmt->fetchAll() as $row) {
        if (isset($days[$row['d']])) {
            $days[$row['d']] = (float)$row['total'];
        }
    }

    // Số lượng sản phẩm theo danh mục
    $catStmt = $pdo->query(
        'SELECT category, COUNT(*) AS total FROM products GROUP BY category ORDER BY total DESC'
    );
    $cats = $catStmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'revenue' => [
            'labels' => array_map(fn($d) => date('d/m', strtotime($d)), array_keys($days)),
            'values' => array_values($days),
        ],
        'categories' => [
            'labels' => array_column($cats, 'category'),
            'values' => array_map('intval', array_column($cats, 'total')),
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 8. Chatbot AI Tư vấn chọn vợt & giày cầu lông (RAG Mini: MySQL + Gemini API + Redis Rate Limit)
if ($action === 'ai_chat' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $redis   = RedisCache::instance();
    $ip      = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $rateKey = 'scl:rate:ai:' . md5($ip);

    if ($redis->isConnected()) {
        $count = $redis->incrementRateLimit($rateKey, 60);
        if ($count > 15) {
            http_response_code(429);
            echo json_encode([
                'ok'    => false,
                'reply' => 'Bạn đang hỏi khá nhanh. Vui lòng đợi vài giây rồi thử lại nhé!',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $rawJson = file_get_contents('php://input');
    $body    = json_decode((string)$rawJson, true);
    $message = is_array($body) ? trim((string)($body['message'] ?? '')) : trim((string)($_POST['message'] ?? ''));
    $history = (is_array($body) && is_array($body['history'] ?? null)) ? $body['history'] : [];

    $advisor = new AiAdvisor($pdo);
    $result  = $advisor->ask($message, $history);

    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Action không hợp lệ.'], JSON_UNESCAPED_UNICODE);

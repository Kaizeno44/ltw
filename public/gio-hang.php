<?php
require_once dirname(__DIR__) . '/config/connect.php';

$message   = '';
$error     = '';
$orderDone = null;

// Cấu hình thanh toán tự động SePay (đọc an toàn từ file .env)
$sepayConfig = require dirname(__DIR__) . '/config/sepay_config.php';
$hasSepayAccount = trim((string)($sepayConfig['account_no'] ?? '')) !== '';

// Dự phòng Ví MoMo (đọc từ .env nếu chưa điền SEPAY_ACCOUNT_NO)
$momoConfig = [
    'phone'        => env('MOMO_PHONE', ''),
    'account_name' => env('MOMO_ACCOUNT_NAME', 'SHOP CAU LONG SPORTS'),
];

// Chuẩn hóa giỏ hàng (hỗ trợ cả định dạng cũ [pid => qty] lẫn mới [key => [product_id, size, qty]])
$normalizeCart = function () use ($pdo): void {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
        return;
    }
    $normalized = [];
    foreach ($_SESSION['cart'] as $k => $v) {
        if (is_array($v) && isset($v['product_id'])) {
            $pid  = (int)$v['product_id'];
            $size = trim((string)($v['size'] ?? 'Tiêu chuẩn (Free Size)'));
            $qty  = max(1, (int)($v['qty'] ?? 1));
            $key  = $pid . '::' . $size;
            if (isset($normalized[$key])) {
                $normalized[$key]['qty'] += $qty;
            } else {
                $normalized[$key] = ['product_id' => $pid, 'size' => $size, 'qty' => $qty];
            }
        } else {
            $pid = (int)$k;
            $qty = max(1, (int)$v);
            if ($pid <= 0) continue;
            $st = $pdo->prepare('SELECT category FROM products WHERE id = :id LIMIT 1');
            $st->execute([':id' => $pid]);
            $cat  = (string)($st->fetchColumn() ?: '');
            $size = product_size_options($cat)['options'][0] ?? 'Tiêu chuẩn (Free Size)';
            $key  = $pid . '::' . $size;
            $normalized[$key] = ['product_id' => $pid, 'size' => $size, 'qty' => $qty];
        }
    }
    $_SESSION['cart'] = $normalized;
};
$normalizeCart();

// Xử lý thao tác giỏ hàng & đặt hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid  = (int)($_POST['product_id'] ?? 0);
        $qty  = max(1, (int)($_POST['quantity'] ?? 1));
        $size = trim((string)($_POST['size'] ?? ''));
        if ($pid > 0) {
            if ($size === '') {
                $st = $pdo->prepare('SELECT category FROM products WHERE id = :id LIMIT 1');
                $st->execute([':id' => $pid]);
                $size = product_size_options((string)($st->fetchColumn() ?: ''))['options'][0] ?? 'Tiêu chuẩn (Free Size)';
            }
            $cartKey = $pid . '::' . $size;
            $curQty  = (int)($_SESSION['cart'][$cartKey]['qty'] ?? 0);
            $_SESSION['cart'][$cartKey] = [
                'product_id' => $pid,
                'size'       => $size,
                'qty'        => $curQty + $qty,
            ];
            $_SESSION['cart_owner'] = current_cart_owner();
            $message = 'Đã thêm sản phẩm (' . $size . ') vào giỏ hàng!';
        }
    } elseif ($action === 'update') {
        $cartKey = (string)($_POST['cart_key'] ?? '');
        $qty     = (int)($_POST['quantity'] ?? 1);
        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$cartKey]);
            } else {
                $_SESSION['cart'][$cartKey]['qty'] = $qty;
            }
            $message = 'Đã cập nhật giỏ hàng.';
        }
    } elseif ($action === 'remove') {
        $cartKey = (string)($_POST['cart_key'] ?? '');
        if ($cartKey !== '') {
            unset($_SESSION['cart'][$cartKey]);
            $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';
        }
    } elseif ($action === 'checkout') {
        $cartSession = $_SESSION['cart'] ?? [];
        if (empty($cartSession)) {
            $error = 'Giỏ hàng đang trống.';
        } else {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $address  = trim((string)($_POST['address'] ?? ''));
            $district = trim((string)($_POST['district'] ?? ''));
            $city     = trim((string)($_POST['city'] ?? ''));
            $method   = ($_POST['payment_method'] ?? 'COD') === 'Bank' ? 'Bank' : 'COD';
            $note     = trim((string)($_POST['note'] ?? ''));

            if ($fullName === '' || $phone === '' || $email === '' || $address === '') {
                $error = 'Vui lòng điền đầy đủ thông tin nhận hàng.';
            } else {
                $ids = array_values(array_unique(array_map(fn($it) => (int)$it['product_id'], $cartSession)));
                $in  = implode(',', array_fill(0, count($ids), '?'));
                $st  = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
                $st->execute($ids);
                $dbProducts = [];
                foreach ($st->fetchAll() as $row) {
                    $dbProducts[(int)$row['id']] = $row;
                }

                $subtotal = 0;
                $itemsToSave = [];
                foreach ($cartSession as $entry) {
                    $pid  = (int)$entry['product_id'];
                    $size = (string)($entry['size'] ?? '');
                    $qty  = (int)($entry['qty'] ?? 1);
                    if (!isset($dbProducts[$pid])) continue;
                    $p = $dbProducts[$pid];
                    $subtotal += (float)$p['price'] * $qty;
                    $itemsToSave[] = ['product' => $p, 'size' => $size, 'qty' => $qty];
                }

                $shipping   = ($subtotal <= 2000 || $subtotal >= 2000000) ? 0 : 30000;
                $finalTotal = $subtotal + $shipping;
                $userId     = $_SESSION['user']['id'] ?? null;

                // Đảm bảo có user_id hợp lệ cho ràng buộc khóa ngoại orders.user_id NOT NULL
                if ($userId === null) {
                    $uCheck = $pdo->prepare('SELECT id FROM users WHERE email = :em LIMIT 1');
                    $uCheck->execute([':em' => $email]);
                    $existingUser = $uCheck->fetch();
                    if ($existingUser) {
                        $userId = (int)$existingUser['id'];
                    } else {
                        $uIns = $pdo->prepare('INSERT INTO users (name, email, phone, password, address, city, district) VALUES (:n, :e, :p, :pw, :a, :c, :d)');
                        $uIns->execute([
                            ':n'  => $fullName,
                            ':e'  => $email,
                            ':p'  => $phone,
                            ':pw' => password_hash('123456', PASSWORD_BCRYPT),
                            ':a'  => $address,
                            ':c'  => $city,
                            ':d'  => $district,
                        ]);
                        $userId = (int)$pdo->lastInsertId();
                    }
                }

                $pdo->beginTransaction();
                try {
                    $ordStmt = $pdo->prepare(
                        'INSERT INTO orders (user_id, full_name, phone, email, address, city, district, payment_method, total_price, shipping_fee, final_total, status, payment_status, note)
                         VALUES (:uid, :fn, :ph, :em, :ad, :ci, :di, :pm, :tp, :sf, :ft, "Chờ xử lý", "Chưa thanh toán", :nt)'
                    );
                    $ordStmt->execute([
                        ':uid' => $userId,
                        ':fn'  => $fullName,
                        ':ph'  => $phone,
                        ':em'  => $email,
                        ':ad'  => $address,
                        ':ci'  => $city,
                        ':di'  => $district,
                        ':pm'  => $method,
                        ':tp'  => $subtotal,
                        ':sf'  => $shipping,
                        ':ft'  => $finalTotal,
                        ':nt'  => $note,
                    ]);
                    $orderId = (int)$pdo->lastInsertId();

                    $itemStmt = $pdo->prepare(
                        'INSERT INTO order_items (order_id, product_id, product_name, serial_number, price, quantity, warranty_expire_date)
                         VALUES (:oid, :pid, :pname, :sn, :pr, :qty, :exp)'
                    );
                    $stockStmt = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - :qty) WHERE id = :pid');

                    $seq = 1;
                    $createdSerials = [];
                    foreach ($itemsToSave as $entry) {
                        $p    = $entry['product'];
                        $size = trim((string)($entry['size'] ?? ''));
                        $qty  = $entry['qty'];
                        $displayName = $size !== '' ? ($p['name'] . ' (' . $size . ')') : $p['name'];
                        $sn  = sprintf('SCL-%s-%04d%02d', date('Y'), $orderId, $seq++);
                        $exp = date('Y-m-d', strtotime('+12 months'));
                        $itemStmt->execute([
                            ':oid'   => $orderId,
                            ':pid'   => (int)$p['id'],
                            ':pname' => $displayName,
                            ':sn'    => $sn,
                            ':pr'    => (float)$p['price'],
                            ':qty'   => $qty,
                            ':exp'   => $exp,
                        ]);
                        $stockStmt->execute([':qty' => $qty, ':pid' => (int)$p['id']]);
                        $createdSerials[] = ['name' => $displayName, 'serial' => $sn, 'expire' => $exp];
                    }

                    $pdo->commit();
                    unset($_SESSION['cart'], $_SESSION['cart_owner']);

                    // Đẩy sự kiện đơn hàng mới vào hàng đợi RabbitMQ (xử lý bất đồng bộ bởi worker.php)
                    $mq = new RabbitMQClient();
                    $mq->publish('shopcaulong_orders', [
                        'event'          => 'order_created',
                        'order_id'       => $orderId,
                        'full_name'      => $fullName,
                        'email'          => $email,
                        'phone'          => $phone,
                        'payment_method' => $method,
                        'total'          => $finalTotal,
                        'serials'        => $createdSerials,
                        'created_at'     => date('Y-m-d H:i:s'),
                    ]);

                    $orderDone = [
                        'id'             => $orderId,
                        'total'          => $finalTotal,
                        'payment_method' => $method,
                        'serials'        => $createdSerials,
                    ];
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Lỗi lưu đơn hàng: ' . $e->getMessage();
                }
            }
        }
    }
}

// Đọc sản phẩm trong giỏ từ MySQL
$cartItems = [];
$subtotal  = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_values(array_unique(array_map(fn($it) => (int)$it['product_id'], $_SESSION['cart'])));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
    $st->execute($ids);
    $dbMap = [];
    foreach ($st->fetchAll() as $p) {
        $dbMap[(int)$p['id']] = $p;
    }
    foreach ($_SESSION['cart'] as $cartKey => $entry) {
        $pid = (int)$entry['product_id'];
        if (!isset($dbMap[$pid])) continue;
        $p    = $dbMap[$pid];
        $size = (string)($entry['size'] ?? 'Tiêu chuẩn (Free Size)');
        $qty  = max(1, (int)($entry['qty'] ?? 1));
        $line = (float)$p['price'] * $qty;
        $subtotal += $line;
        $cartItems[] = [
            'cart_key' => $cartKey,
            'product'  => $p,
            'size'     => $size,
            'qty'      => $qty,
            'line'     => $line,
        ];
    }
}
$shipping   = ($subtotal === 0 || $subtotal <= 2000 || $subtotal >= 2000000) ? 0 : 30000;
$finalTotal = $subtotal + $shipping;

$pageTitle = 'Giỏ hàng & Thanh toán - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Giỏ hàng &amp; Thanh toán</strong>
    </div>

    <?php if ($message !== ''): ?>
      <div class="card-box" style="background: #dcfce7; color: #166534; padding: 12px 18px;"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="card-box" style="background: #fee2e2; color: #991b1b; padding: 12px 18px;"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($orderDone): ?>
      <section class="card-box" style="border: 2px solid var(--accent-green);">
        <h2 style="color: var(--accent-green-dark); margin-bottom: 10px;">✅ Đặt hàng thành công! Mã đơn: #<?= (int)$orderDone['id'] ?></h2>
        <p style="margin-bottom: 14px;">
          Phương thức: <strong><?= $orderDone['payment_method'] === 'Bank' ? ($hasSepayAccount ? 'Chuyển khoản QR tự động (SePay)' : 'Chuyển khoản Ví MoMo') : 'Thanh toán khi nhận hàng (COD)' ?></strong>
          &nbsp;|&nbsp; Tổng thanh toán: <strong style="color: var(--accent-red); font-size: 18px;"><?= vnd($orderDone['total']) ?></strong>
        </p>

        <?php if ($orderDone['payment_method'] === 'Bank'):
          $transferContent = ($hasSepayAccount ? 'SEVQR ' : '') . 'SHOPCAULONGDH' . (int)$orderDone['id'];
          $amountInt       = (int)round($orderDone['total']);
          if ($hasSepayAccount) {
              $qrUrl = sprintf(
                  'https://qr.sepay.vn/img?acc=%s&bank=%s&amount=%d&des=%s',
                  rawurlencode($sepayConfig['account_no']),
                  rawurlencode($sepayConfig['bank_code']),
                  $amountInt,
                  rawurlencode($transferContent)
              );
          } else {
              $qrUrl = 'assets/images/momo-qr.jpg';
          }
        ?>
          <div id="payment-qr-box" class="momo-qr-box" style="<?= $hasSepayAccount ? 'background:#eff6ff;border-color:#60a5fa;' : '' ?>">
            <div style="background: #fff; padding: 12px; border-radius: 10px; text-align: center; box-shadow: var(--shadow-card); border: 2px solid <?= $hasSepayAccount ? '#1d4ed8' : '#a50064' ?>;">
              <div style="font-weight: 800; color: <?= $hasSepayAccount ? '#1d4ed8' : '#a50064' ?>; font-size: 14px; margin-bottom: 8px;">
                <?= $hasSepayAccount ? 'VIETQR SEPAY TỰ ĐỘNG' : 'VÍ ĐIỆN TỬ MOMO' ?>
              </div>
              <img src="<?= e($qrUrl) ?>" alt="Mã QR thanh toán đơn #<?= (int)$orderDone['id'] ?>" style="width: 100%; border-radius: 6px;">
            </div>
            <div>
              <h3 style="color: <?= $hasSepayAccount ? '#1d4ed8' : '#a50064' ?>; margin-bottom: 10px;">
                <i class="ri-qr-scan-2-line"></i> Quét mã QR bằng App Ngân hàng hoặc MoMo
              </h3>
              <?php if ($hasSepayAccount): ?>
                <p style="margin-bottom: 8px;"><strong>Ngân hàng:</strong> <?= e($sepayConfig['bank_name']) ?></p>
                <p style="margin-bottom: 8px;">
                  <strong>Số tài khoản:</strong>
                  <code style="font-size: 16px; font-weight: 800; color: #1d4ed8;"><?= e($sepayConfig['account_no']) ?></code>
                  <button type="button" class="btn btn-outline" style="padding: 3px 10px; font-size: 12px; margin-left: 6px;" onclick="navigator.clipboard.writeText('<?= e($sepayConfig['account_no']) ?>'); this.textContent='Đã copy';">Copy</button>
                </p>
                <p style="margin-bottom: 8px;"><strong>Chủ tài khoản:</strong> <?= e($sepayConfig['account_name']) ?></p>
              <?php else: ?>
                <p style="margin-bottom: 8px;"><strong>Ví nhận tiền:</strong> Ví MoMo</p>
                <p style="margin-bottom: 8px;">
                  <strong>Số điện thoại MoMo:</strong>
                  <code style="font-size: 16px; font-weight: 800; color: #a50064;"><?= e($momoConfig['phone']) ?></code>
                  <button type="button" class="btn btn-outline" style="padding: 3px 10px; font-size: 12px; margin-left: 6px;" onclick="navigator.clipboard.writeText('<?= e($momoConfig['phone']) ?>'); this.textContent='Đã copy';">Copy</button>
                </p>
              <?php endif; ?>
              <p style="margin-bottom: 8px;">
                <strong>Số tiền cần chuyển:</strong>
                <strong style="color: var(--accent-red); font-size: 16px;"><?= vnd($orderDone['total']) ?></strong>
                <button type="button" class="btn btn-outline" style="padding: 3px 10px; font-size: 12px; margin-left: 6px;" onclick="navigator.clipboard.writeText('<?= $amountInt ?>'); this.textContent='Đã copy';">Copy</button>
              </p>
              <p style="margin-bottom: 12px;">
                <strong>Nội dung chuyển khoản (bắt buộc đúng):</strong>
                <code style="background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 4px; font-weight: 700;"><?= e($transferContent) ?></code>
                <button type="button" class="btn btn-outline" style="padding: 3px 10px; font-size: 12px; margin-left: 6px;" onclick="navigator.clipboard.writeText('<?= e($transferContent) ?>'); this.textContent='Đã copy';">Copy</button>
              </p>

              <div id="payment-live-status" style="padding: 10px 14px; background: #fef9c3; color: #854d0e; border-radius: 8px; font-size: 13.5px; font-weight: 600; margin-bottom: 12px;">
                ⏳ Đang chờ thanh toán... Hệ thống tự động kiểm tra mỗi 3 giây.
              </div>

              <div style="margin-bottom: 8px;">
                <button type="button" class="btn js-confirm-momo" data-order-id="<?= (int)$orderDone['id'] ?>" style="background: <?= $hasSepayAccount ? '#1d4ed8' : '#a50064' ?>; color: #fff;">
                  <i class="ri-check-double-line"></i> Tôi đã chuyển khoản
                </button>
              </div>
              <p id="momo-confirm-note" style="font-size: 13px; color: var(--text-muted);">
                * Khi tiền vào tài khoản, SePay sẽ tự động xác nhận và chuyển đơn sang <strong>Đã thanh toán</strong> sau vài giây.
              </p>
            </div>
          </div>
          <script>
            (function () {
              const orderId = <?= (int)$orderDone['id'] ?>;
              const statusBox = document.getElementById('payment-live-status');
              const qrBox = document.getElementById('payment-qr-box');
              const timer = setInterval(async () => {
                try {
                  const res = await fetch('api.php?action=check_payment&order_id=' + orderId);
                  const data = await res.json();
                  if (data.ok && data.paid) {
                    clearInterval(timer);
                    if (statusBox) {
                      statusBox.style.background = '#dcfce7';
                      statusBox.style.color = '#166534';
                      statusBox.innerHTML = '🎉 THANH TOÁN THÀNH CÔNG! Hệ thống SePay đã tự động xác nhận đơn hàng #' + orderId + '.';
                    }
                    if (qrBox) {
                      qrBox.style.background = '#ecfdf5';
                      qrBox.style.borderColor = '#22c55e';
                    }
                  }
                } catch (e) {}
              }, 3000);
            })();
          </script>
        <?php endif; ?>

        <p style="margin-bottom: 10px;"><strong>Mã Seri bảo hành điện tử của bạn:</strong></p>
        <div class="table-responsive">
          <table class="styled-table">
            <thead><tr><th>Sản phẩm</th><th>Mã Seri</th><th>Hạn bảo hành</th></tr></thead>
            <tbody>
              <?php foreach ($orderDone['serials'] as $s): ?>
                <tr>
                  <td><?= e($s['name']) ?></td>
                  <td><code><?= e($s['serial']) ?></code></td>
                  <td><?= e($s['expire']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div style="margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap;">
          <a href="tra-cuu-don-hang.php?order_query=<?= (int)$orderDone['id'] ?>" class="btn btn-navy">Tra cứu đơn hàng #<?= (int)$orderDone['id'] ?></a>
          <a href="san-pham.php" class="btn btn-red">Tiếp tục mua sắm</a>
        </div>
      </section>
    <?php elseif (empty($cartItems)): ?>
      <section class="card-box" style="text-align: center; padding: 48px 20px;">
        <p style="font-size: 16px; color: var(--text-muted); margin-bottom: 16px;">Giỏ hàng của bạn đang trống.</p>
        <a href="san-pham.php" class="btn btn-red">Khám phá sản phẩm ngay</a>
      </section>
    <?php else: ?>
      <section class="card-box">
        <h1 style="font-size: 22px; color: var(--nav-blue); margin-bottom: 16px;">1. Giỏ hàng của bạn</h1>
        <div class="table-responsive">
          <table class="styled-table">
          <thead>
            <tr>
              <th>Sản phẩm</th>
              <th>Đơn giá</th>
              <th>Số lượng</th>
              <th>Thành tiền</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cartItems as $ci): $p = $ci['product']; ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="<?= e($p['image']) ?>" alt="" style="width: 56px; height: 56px; object-fit: contain; border-radius: 6px; border: 1px solid var(--border-light);">
                    <div>
                      <a href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>" style="font-weight: 600; color: var(--nav-blue);"><?= e($p['name']) ?></a>
                      <div style="margin-top: 4px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; background: #fff1f2; color: var(--accent-red); border: 1px solid #fecdd3; font-size: 12px; font-weight: 700;">
                          Size / Phân loại: <?= e($ci['size']) ?>
                        </span>
                        <span style="font-size: 12px; color: var(--text-muted);">SKU: <?= e($p['sku']) ?></span>
                      </div>
                    </div>
                  </div>
                </td>
                <td><?= vnd($p['price']) ?></td>
                <td>
                  <form action="gio-hang.php" method="post" class="js-cart-qty-form" data-cart-key="<?= e($ci['cart_key']) ?>" style="display: inline-flex; align-items: center;">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="cart_key" value="<?= e($ci['cart_key']) ?>">
                    <div class="qty-control">
                      <button type="button" class="qty-btn js-qty-minus">−</button>
                      <input type="number" name="quantity" class="js-cart-qty-input" value="<?= (int)$ci['qty'] ?>" min="1" max="<?= max(1, (int)$p['stock']) ?>">
                      <button type="button" class="qty-btn js-qty-plus">+</button>
                    </div>
                  </form>
                </td>
                <td class="js-line-total" style="font-weight: 700; color: var(--accent-red);"><?= vnd($ci['line']) ?></td>
                <td>
                  <form action="gio-hang.php" method="post">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="cart_key" value="<?= e($ci['cart_key']) ?>">
                    <button type="submit" class="btn btn-outline" style="padding: 6px 10px; color: var(--accent-red);">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="4" style="text-align: right;"><strong>Tạm tính:</strong></td><td><strong id="cart-subtotal"><?= vnd($subtotal) ?></strong></td></tr>
            <tr><td colspan="4" style="text-align: right;"><strong>Phí vận chuyển:</strong></td><td id="cart-shipping"><?= $shipping === 0 ? 'Miễn phí' : vnd($shipping) ?></td></tr>
            <tr><td colspan="4" style="text-align: right;"><strong>Tổng thanh toán:</strong></td><td id="cart-final-total" style="font-size: 18px; font-weight: 800; color: var(--accent-red);"><?= vnd($finalTotal) ?></td></tr>
          </tfoot>
        </table>
        </div>
      </section>

      <section class="card-box">
        <h2 style="font-size: 22px; color: var(--nav-blue); margin-bottom: 16px;">2. Thông tin giao hàng &amp; Thanh toán</h2>
        <?php $u = $_SESSION['user'] ?? []; ?>
        <form id="checkout-form" action="gio-hang.php" method="post" novalidate>
          <input type="hidden" name="action" value="checkout">
          <div class="form-grid">
            <div class="form-group">
              <label>Họ và tên người nhận (*)</label>
              <input type="text" name="full_name" class="form-control" required value="<?= e($u['name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Số điện thoại (*)</label>
              <input type="tel" name="phone" class="form-control" required value="<?= e($u['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Email (*)</label>
              <input type="email" name="email" class="form-control" required value="<?= e($u['email'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Địa chỉ nhận hàng (*)</label>
              <input type="text" name="address" class="form-control" required value="<?= e($u['address'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Quận / Huyện (*)</label>
              <input type="text" name="district" class="form-control" required value="<?= e($u['district'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Tỉnh / Thành phố (*)</label>
              <input type="text" name="city" class="form-control" required value="<?= e($u['city'] ?? 'TP. Hồ Chí Minh') ?>">
            </div>
          </div>

          <div class="form-group">
            <label>Phương thức thanh toán</label>
            <div style="display: flex; gap: 20px; margin-top: 6px; flex-wrap: wrap;">
              <label style="font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">
                <input type="radio" name="payment_method" value="COD" checked onchange="document.getElementById('bank-preview').style.display='none'"> Thanh toán khi nhận hàng (COD)
              </label>
              <label style="font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">
                <input type="radio" name="payment_method" value="Bank" onchange="document.getElementById('bank-preview').style.display='block'"> Chuyển khoản QR tự động (SePay / Ngân hàng / MoMo)
              </label>
            </div>
            <div id="bank-preview" style="display: none; margin-top: 12px; padding: 14px 16px; background: #eff6ff; border: 1px dashed #60a5fa; border-radius: 8px; font-size: 14px;">
              <strong style="color: #1d4ed8;"><i class="ri-qr-scan-2-line"></i> Thanh toán chuyển khoản QR tự động qua SePay:</strong><br>
              <?php if ($hasSepayAccount): ?>
                Ngân hàng: <strong><?= e($sepayConfig['bank_name']) ?></strong> — STK: <code style="font-weight: 700; color: #1d4ed8;"><?= e($sepayConfig['account_no']) ?></code><br>
              <?php endif; ?>
              <span style="color: var(--text-muted);">Mã QR tự động điền sẵn số tiền <strong id="bank-preview-total"><?= vnd($finalTotal) ?></strong> và nội dung chuyển khoản sẽ hiện ngay sau khi bấm <strong>Xác nhận đặt hàng</strong>.</span>
            </div>
          </div>

          <div class="form-group">
            <label>Ghi chú đơn hàng</label>
            <textarea name="note" rows="3" class="form-control" placeholder="Ví dụ: Giao giờ hành chính..."></textarea>
          </div>

          <button type="submit" class="btn btn-red">Xác nhận đặt hàng</button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

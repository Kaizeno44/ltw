<?php
require_once __DIR__ . '/connect.php';

$msg = '';
$err = '';

if (isset($_GET['logout'])) {
    unset($_SESSION['user']);
    header('Location: tai-khoan.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $email = trim((string)($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $st = $pdo->prepare('SELECT * FROM users WHERE email = :em LIMIT 1');
        $st->execute([':em' => $email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password'])) {
            $_SESSION['user'] = $u;
            $msg = 'Đăng nhập thành công! Xin chào ' . $u['name'];
        } else {
            $err = 'Email hoặc mật khẩu không đúng.';
        }
    } elseif ($action === 'register') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        if ($name === '' || $email === '' || $phone === '' || mb_strlen($pass) < 6) {
            $err = 'Vui lòng nhập đầy đủ thông tin (mật khẩu tối thiểu 6 ký tự).';
        } else {
            try {
                $ins = $pdo->prepare('INSERT INTO users (name, email, phone, password) VALUES (:n, :e, :p, :pw)');
                $ins->execute([
                    ':n'  => $name,
                    ':e'  => $email,
                    ':p'  => $phone,
                    ':pw' => password_hash($pass, PASSWORD_BCRYPT),
                ]);
                $msg = 'Đăng ký thành công! Bạn có thể đăng nhập ngay.';
            } catch (PDOException $e) {
                $err = 'Email này đã được đăng ký.';
            }
        }
    }
}

// Tra cứu đơn hàng từ MySQL
$orderQuery  = trim((string)($_GET['order_query'] ?? ''));
$foundOrders = [];
if ($orderQuery !== '') {
    $idNum = ctype_digit(ltrim($orderQuery, '#')) ? (int)ltrim($orderQuery, '#') : 0;
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = :id OR phone = :ph OR email = :em ORDER BY order_date DESC');
    $st->execute([':id' => $idNum, ':ph' => $orderQuery, ':em' => $orderQuery]);
    $foundOrders = $st->fetchAll();
}

// Kiểm tra bảo hành từ MySQL
$serialQuery    = trim((string)($_GET['serial'] ?? ''));
$warrantyResult = null;
if ($serialQuery !== '') {
    $st = $pdo->prepare(
        'SELECT oi.*, o.order_date, o.full_name, o.phone
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         WHERE oi.serial_number = :sn LIMIT 1'
    );
    $st->execute([':sn' => $serialQuery]);
    $warrantyResult = $st->fetch() ?: false;
}

$pageTitle = 'Tài khoản & Tra cứu - Shop Cầu Lông';
require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Tài khoản &amp; Tra cứu</strong>
    </div>

    <?php if ($msg !== ''): ?>
      <div class="card-box" style="background: #dcfce7; color: #166534; padding: 12px 18px;"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($err !== ''): ?>
      <div class="card-box" style="background: #fee2e2; color: #991b1b; padding: 12px 18px;"><?= e($err) ?></div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['user'])): $u = $_SESSION['user']; ?>
      <section class="card-box">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
          <div>
            <h2 style="color: var(--nav-blue);">Xin chào, <?= e($u['name']) ?></h2>
            <p style="color: var(--text-muted);"><?= e($u['email']) ?> | <?= e($u['phone']) ?></p>
          </div>
          <a href="tai-khoan.php?logout=1" class="btn btn-outline">Đăng xuất</a>
        </div>
      </section>
    <?php else: ?>
      <div class="form-grid">
        <section id="dang-nhap" class="card-box">
          <h2 style="font-size: 20px; color: var(--nav-blue); margin-bottom: 6px;">Đăng nhập thành viên</h2>
          <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">Demo: <code>khach@demo.vn</code> / <code>123456</code></p>
          <form action="tai-khoan.php" method="post">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" class="form-control" required placeholder="khach@demo.vn">
            </div>
            <div class="form-group">
              <label>Mật khẩu</label>
              <input type="password" name="password" class="form-control" required placeholder="••••••">
            </div>
            <button type="submit" class="btn btn-navy" style="width: 100%;">Đăng nhập</button>
          </form>
        </section>

        <section id="dang-ky" class="card-box">
          <h2 style="font-size: 20px; color: var(--nav-blue); margin-bottom: 14px;">Đăng ký tài khoản mới</h2>
          <form action="tai-khoan.php" method="post">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
              <label>Họ và tên</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Số điện thoại</label>
              <input type="tel" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Mật khẩu (tối thiểu 6 ký tự)</label>
              <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <button type="submit" class="btn btn-red" style="width: 100%;">Tạo tài khoản</button>
          </form>
        </section>
      </div>
    <?php endif; ?>

    <!-- Tra cứu đơn hàng & Bảo hành -->
    <div class="form-grid">
      <section id="tra-cuu" class="card-box">
        <h2 style="font-size: 20px; color: var(--nav-blue); margin-bottom: 12px;">
          <i class="ri-file-search-line" style="color: var(--accent-red);"></i> Tra cứu đơn hàng
        </h2>
        <form action="tai-khoan.php#tra-cuu" method="get">
          <div class="form-group">
            <label>Nhập mã đơn hàng, SĐT hoặc Email</label>
            <input type="text" name="order_query" value="<?= e($orderQuery) ?>" class="form-control" required placeholder="VD: 1 hoặc 0912345678">
          </div>
          <button type="submit" class="btn btn-navy">Tra cứu ngay</button>
        </form>

        <?php if ($orderQuery !== ''): ?>
          <div style="margin-top: 16px;">
            <?php if (empty($foundOrders)): ?>
              <p style="color: var(--accent-red);">Không tìm thấy đơn hàng nào.</p>
            <?php else: ?>
              <?php foreach ($foundOrders as $o): ?>
                <div class="js-order-row" style="padding: 12px 0; border-top: 1px solid var(--border-light); font-size: 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                  <div>
                    <strong>Đơn #<?= (int)$o['id'] ?></strong> — <?= e($o['full_name']) ?> (<?= e($o['phone']) ?>)<br>
                    Tổng tiền: <strong style="color: var(--accent-red);"><?= vnd($o['final_total']) ?></strong> |
                    Trạng thái: <strong class="js-order-status"><?= e($o['status']) ?></strong>
                    (<span class="js-payment-status"><?= e($o['payment_status']) ?></span>)
                  </div>
                  <?php if ($o['status'] === 'Chờ xử lý'): ?>
                    <button type="button" class="btn btn-outline js-cancel-order" data-order-id="<?= (int)$o['id'] ?>" style="padding: 6px 12px; color: var(--accent-red); border-color: var(--accent-red);">
                      Hủy đơn
                    </button>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </section>

      <section id="bao-hanh" class="card-box">
        <h2 style="font-size: 20px; color: var(--nav-blue); margin-bottom: 12px;">
          <i class="ri-shield-check-line" style="color: var(--accent-red);"></i> Kiểm tra bảo hành
        </h2>
        <form action="tai-khoan.php#bao-hanh" method="get">
          <div class="form-group">
            <label>Nhập mã số Seri sản phẩm</label>
            <input type="text" name="serial" value="<?= e($serialQuery) ?>" class="form-control" required placeholder="VD: SCL-2026-000101">
          </div>
          <button type="submit" class="btn btn-red">Kiểm tra bảo hành</button>
        </form>

        <?php if ($serialQuery !== ''): ?>
          <div style="margin-top: 16px; font-size: 14px;">
            <?php if (!$warrantyResult): ?>
              <p style="color: var(--accent-red);">Không tìm thấy mã Seri này trong hệ thống.</p>
            <?php else: ?>
              <div style="padding: 12px; background: #ecfdf5; border-radius: 8px;">
                <strong><?= e($warrantyResult['product_name']) ?></strong><br>
                Khách hàng: <?= e($warrantyResult['full_name']) ?> (<?= e($warrantyResult['phone']) ?>)<br>
                Ngày mua: <?= e($warrantyResult['order_date']) ?><br>
                Hạn bảo hành: <strong style="color: var(--accent-green-dark);"><?= e($warrantyResult['warranty_expire_date']) ?></strong>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

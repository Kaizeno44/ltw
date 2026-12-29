<?php
require_once dirname(__DIR__) . '/config/connect.php';

// Đảm bảo có sẵn tài khoản demo cho cả 2 Role: Admin & Khách hàng
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("admin", :pw, "admin@shopcaulong.vn", "0925931331")')
    ->execute([':pw' => password_hash('admin123', PASSWORD_BCRYPT)]);
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("quantri", :pw, "quantri@shopcaulong.vn", "0925931332")')
    ->execute([':pw' => password_hash('Quantri@2026', PASSWORD_BCRYPT)]);
$pdo->prepare('INSERT IGNORE INTO users (name, email, phone, password, address, city, district) VALUES ("Nguyễn Văn Khách", "khachhang@shopcaulong.vn", "0909123456", :pw, "123 Võ Oanh, P.25", "TP. Hồ Chí Minh", "Bình Thạnh")')
    ->execute([':pw' => password_hash('123456', PASSWORD_BCRYPT)]);

$auth = new Auth($pdo);

// Nếu đã đăng nhập rồi thì điều hướng đúng theo role
if ($auth->isAdmin()) {
    header('Location: admin.php');
    exit;
}
if ($auth->isCustomer()) {
    header('Location: tai-khoan.php');
    exit;
}

$err = '';
$rememberId = $_COOKIE['remember_login'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginId  = trim((string)($_POST['login_id'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if ($loginId === '' || $password === '') {
        $err = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.';
    } else {
        // Redis Rate Limiting: tối đa 5 lần đăng nhập sai trong 60 giây (tự bỏ qua nếu Redis chưa bật)
        $redis   = RedisCache::instance();
        $ip      = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $rateKey = 'scl:rate:login:' . md5($ip);
        $attempts = $redis->isConnected() ? (int)($redis->get($rateKey) ?? 0) : 0;

        if ($attempts >= 5) {
            $wait = max(1, $redis->ttl($rateKey));
            $err  = "Bạn đã đăng nhập sai quá 5 lần. Vui lòng thử lại sau {$wait} giây (Redis Rate Limit).";
        } else {
            $role = $auth->attemptLogin($loginId, $password, $remember);
            if ($role === 'admin') {
                if ($redis->isConnected()) {
                    $redis->del($rateKey);
                }
                header('Location: admin.php');
                exit;
            }
            if ($role === 'customer') {
                if ($redis->isConnected()) {
                    $redis->del($rateKey);
                }
                header('Location: tai-khoan.php');
                exit;
            }
            if ($redis->isConnected()) {
                $redis->incrementRateLimit($rateKey, 60);
            }
            $err = 'Tài khoản hoặc mật khẩu không chính xác.';
        }
    }
}

$pageTitle = 'Đăng nhập - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Đăng nhập</strong>
    </div>

    <div class="card-box" style="max-width: 460px; margin: 16px auto;">
      <h1 style="font-size: 24px; color: var(--nav-blue); margin-bottom: 6px; text-align: center;">Đăng nhập hệ thống</h1>
      <p style="font-size: 13.5px; color: var(--text-muted); text-align: center; margin-bottom: 20px;">
        Hệ thống tự động phân quyền <strong>Khách hàng</strong> hoặc <strong>Quản trị viên (Admin)</strong> theo tài khoản của bạn.
      </p>

      <?php if ($err !== ''): ?>
        <div style="padding: 10px 14px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
          <?= e($err) ?>
        </div>
      <?php endif; ?>

      <form action="dang-nhap.php" method="post">
        <div class="form-group">
          <label for="login_id">Email hoặc Tên đăng nhập</label>
          <input type="text" id="login_id" name="login_id" class="form-control" required value="<?= e($rememberId) ?>" placeholder="Email khách hàng hoặc username Admin...">
        </div>
        <div class="form-group">
          <label for="password">Mật khẩu</label>
          <input type="password" id="password" name="password" class="form-control" required placeholder="Nhập mật khẩu...">
        </div>
        <div class="form-group">
          <label style="font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">
            <input type="checkbox" name="remember" value="1" <?= $rememberId !== '' ? 'checked' : '' ?>>
            Ghi nhớ tài khoản (Cookie 30 ngày)
          </label>
        </div>
        <button type="submit" class="btn btn-navy" style="width: 100%;">Đăng nhập</button>
      </form>

      <p style="text-align: center; margin-top: 18px; font-size: 14px;">
        Chưa có tài khoản khách hàng? <a href="dang-ky.php" style="color: var(--accent-red); font-weight: 700;">Đăng ký ngay</a>
      </p>
    </div>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

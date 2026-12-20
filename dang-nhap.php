<?php
require_once __DIR__ . '/connect.php';

// Đảm bảo có sẵn tài khoản admin (0925931331) & quantri (0925931332)
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("admin", :pw, "admin@shopcaulong.vn", "0925931331")')
    ->execute([':pw' => password_hash('admin123', PASSWORD_BCRYPT)]);
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("quantri", :pw, "quantri@shopcaulong.vn", "0925931332")')
    ->execute([':pw' => password_hash('Quantri@2026', PASSWORD_BCRYPT)]);

// Nếu đã đăng nhập rồi thì điều hướng đúng theo role
if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}
if (($_SESSION['role'] ?? '') === 'customer' && !empty($_SESSION['user'])) {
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
        // 1. Kiểm tra role ADMIN trước (theo username hoặc email)
        $admStmt = $pdo->prepare('SELECT * FROM admin WHERE username = :u OR email = :e LIMIT 1');
        $admStmt->execute([':u' => $loginId, ':e' => $loginId]);
        $admin = $admStmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['user'], $_SESSION['cart']);
            $_SESSION['admin']      = $admin;
            $_SESSION['role']       = 'admin';
            $_SESSION['cart_owner'] = 'admin:' . (int)$admin['id'];

            if ($remember) {
                setcookie('remember_login', $loginId, time() + 86400 * 30, '/', '', false, true);
            } else {
                setcookie('remember_login', '', time() - 3600, '/');
            }

            header('Location: admin.php');
            exit;
        }

        // 2. Nếu không phải Admin, kiểm tra role KHÁCH HÀNG (bảng users)
        $uStmt = $pdo->prepare('SELECT * FROM users WHERE email = :em LIMIT 1');
        $uStmt->execute([':em' => $loginId]);
        $user = $uStmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $newOwner = 'customer:' . (int)$user['id'];
            if (($_SESSION['cart_owner'] ?? 'guest') !== 'guest' && ($_SESSION['cart_owner'] ?? '') !== $newOwner) {
                unset($_SESSION['cart']);
            }
            unset($_SESSION['admin']);
            $_SESSION['user']       = $user;
            $_SESSION['role']       = 'customer';
            $_SESSION['cart_owner'] = $newOwner;

            if ($remember) {
                setcookie('remember_login', $loginId, time() + 86400 * 30, '/', '', false, true);
            } else {
                setcookie('remember_login', '', time() - 3600, '/');
            }

            header('Location: tai-khoan.php');
            exit;
        }

        $err = 'Tài khoản hoặc mật khẩu không chính xác.';
    }
}

$pageTitle = 'Đăng nhập - Shop Cầu Lông';
require __DIR__ . '/includes/header.php';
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

<?php require __DIR__ . '/includes/footer.php'; ?>

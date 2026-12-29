<?php
require_once dirname(__DIR__) . '/config/connect.php';

if (!empty($_SESSION['user'])) {
    header('Location: tai-khoan.php');
    exit;
}

$err = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2) {
        $err = 'Họ và tên phải có ít nhất 2 ký tự.';
    } elseif (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
        $err = 'Địa chỉ email không đúng định dạng.';
    } elseif (!preg_match('/^(0|\+84)(3|5|7|8|9)[0-9]{8}$/', preg_replace('/\s+/', '', $phone))) {
        $err = 'Số điện thoại Việt Nam phải gồm 10 số (VD: 0912345678).';
    } elseif (mb_strlen($password) < 6) {
        $err = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm) {
        $err = 'Mật khẩu nhập lại không khớp.';
    } else {
        try {
            $ins = $pdo->prepare('INSERT INTO users (name, email, phone, password) VALUES (:n, :e, :p, :pw)');
            $ins->execute([
                ':n'  => $name,
                ':e'  => $email,
                ':p'  => $phone,
                ':pw' => password_hash($password, PASSWORD_BCRYPT),
            ]);
            $msg = 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.';
        } catch (PDOException $e) {
            $err = 'Email này đã được đăng ký trước đó.';
        }
    }
}

$pageTitle = 'Đăng ký tài khoản - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Đăng ký</strong>
    </div>

    <div class="card-box" style="max-width: 480px; margin: 16px auto;">
      <h1 style="font-size: 24px; color: var(--nav-blue); margin-bottom: 6px; text-align: center;">Đăng ký tài khoản mới</h1>
      <p style="font-size: 13.5px; color: var(--text-muted); text-align: center; margin-bottom: 20px;">
        Tạo tài khoản miễn phí để mua sắm nhanh hơn và lưu lịch sử đơn hàng.
      </p>

      <?php if ($msg !== ''): ?>
        <div style="padding: 12px 14px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
          <?= e($msg) ?> <a href="dang-nhap.php" style="font-weight: 700; text-decoration: underline;">Đăng nhập ngay →</a>
        </div>
      <?php endif; ?>
      <?php if ($err !== ''): ?>
        <div style="padding: 10px 14px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
          <?= e($err) ?>
        </div>
      <?php endif; ?>

      <form action="dang-ky.php" method="post">
        <div class="form-group">
          <label for="name">Họ và tên (*)</label>
          <input type="text" id="name" name="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Nguyễn Văn A">
        </div>
        <div class="form-group">
          <label for="email">Email (*)</label>
          <input type="email" id="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com">
        </div>
        <div class="form-group">
          <label for="phone">Số điện thoại (*)</label>
          <input type="tel" id="phone" name="phone" class="form-control" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="0912345678">
        </div>
        <div class="form-group">
          <label for="password">Mật khẩu (tối thiểu 6 ký tự) (*)</label>
          <input type="password" id="password" name="password" class="form-control" required minlength="6" placeholder="••••••">
        </div>
        <div class="form-group">
          <label for="confirm_password">Nhập lại mật khẩu (*)</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6" placeholder="••••••">
        </div>
        <button type="submit" class="btn btn-red" style="width: 100%;">Tạo tài khoản</button>
      </form>

      <p style="text-align: center; margin-top: 18px; font-size: 14px;">
        Đã có tài khoản? <a href="dang-nhap.php" style="color: var(--nav-blue); font-weight: 700;">Đăng nhập</a>
      </p>
    </div>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

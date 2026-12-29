<?php
require_once dirname(__DIR__) . '/config/connect.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['user'], $_SESSION['admin'], $_SESSION['role'], $_SESSION['cart'], $_SESSION['cart_owner']);
    header('Location: dang-nhap.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}

if (empty($_SESSION['user'])) {
    header('Location: dang-nhap.php');
    exit;
}

$userId = (int)$_SESSION['user']['id'];
$msg    = '';
$err    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $name     = trim((string)($_POST['name'] ?? ''));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $address  = trim((string)($_POST['address'] ?? ''));
        $district = trim((string)($_POST['district'] ?? ''));
        $city     = trim((string)($_POST['city'] ?? ''));

        if ($name === '' || $phone === '') {
            $err = 'Vui lòng nhập đầy đủ họ tên và số điện thoại.';
        } else {
            $pdo->prepare('UPDATE users SET name=:n, phone=:p, address=:a, district=:d, city=:c WHERE id=:id')
                ->execute([':n' => $name, ':p' => $phone, ':a' => $address, ':d' => $district, ':c' => $city, ':id' => $userId]);
            $st = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
            $st->execute([':id' => $userId]);
            $_SESSION['user'] = $st->fetch();
            $msg = 'Đã cập nhật thông tin cá nhân thành công!';
        }
    } elseif ($action === 'change_password') {
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $st = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $st->execute([':id' => $userId]);
        $row = $st->fetch();

        if (!$row || !password_verify($oldPass, $row['password'])) {
            $err = 'Mật khẩu hiện tại không đúng.';
        } elseif (mb_strlen($newPass) < 6) {
            $err = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($newPass !== $confirm) {
            $err = 'Mật khẩu xác nhận không khớp.';
        } else {
            $pdo->prepare('UPDATE users SET password = :pw WHERE id = :id')
                ->execute([':pw' => password_hash($newPass, PASSWORD_BCRYPT), ':id' => $userId]);
            $msg = 'Đổi mật khẩu thành công!';
        }
    }
}

$u = $_SESSION['user'];
$pageTitle = 'Tài khoản của tôi - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Tài khoản thành viên</strong>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
      <h1 style="font-size: 24px; color: var(--nav-blue);">Xin chào, <?= e($u['name']) ?></h1>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="tra-cuu-don-hang.php" class="btn btn-navy">Đơn hàng của tôi</a>
        <a href="kiem-tra-bao-hanh.php" class="btn btn-outline">Kiểm tra bảo hành</a>
        <a href="tai-khoan.php?logout=1" class="btn btn-outline" style="color: var(--accent-red);">Đăng xuất</a>
      </div>
    </div>

    <?php if ($msg !== ''): ?>
      <div class="card-box" style="background: #dcfce7; color: #166534; padding: 12px 18px;"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($err !== ''): ?>
      <div class="card-box" style="background: #fee2e2; color: #991b1b; padding: 12px 18px;"><?= e($err) ?></div>
    <?php endif; ?>

    <div class="form-grid">
      <section class="card-box">
        <h2 style="font-size: 19px; color: var(--nav-blue); margin-bottom: 14px;">Cập nhật thông tin cá nhân</h2>
        <form action="tai-khoan.php" method="post">
          <input type="hidden" name="action" value="update_profile">
          <div class="form-group">
            <label>Email</label>
            <input type="email" class="form-control" value="<?= e($u['email']) ?>" disabled>
          </div>
          <div class="form-group">
            <label>Họ và tên (*)</label>
            <input type="text" name="name" class="form-control" required value="<?= e($u['name']) ?>">
          </div>
          <div class="form-group">
            <label>Số điện thoại (*)</label>
            <input type="tel" name="phone" class="form-control" required value="<?= e($u['phone']) ?>">
          </div>
          <div class="form-group">
            <label>Địa chỉ</label>
            <input type="text" name="address" class="form-control" value="<?= e($u['address'] ?? '') ?>">
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label>Quận / Huyện</label>
              <input type="text" name="district" class="form-control" value="<?= e($u['district'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Tỉnh / Thành phố</label>
              <input type="text" name="city" class="form-control" value="<?= e($u['city'] ?? '') ?>">
            </div>
          </div>
          <button type="submit" class="btn btn-navy">Lưu thay đổi</button>
        </form>
      </section>

      <section class="card-box" style="height: fit-content;">
        <h2 style="font-size: 19px; color: var(--nav-blue); margin-bottom: 14px;">Đổi mật khẩu</h2>
        <form action="tai-khoan.php" method="post">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label>Mật khẩu hiện tại (*)</label>
            <input type="password" name="old_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Mật khẩu mới (tối thiểu 6 ký tự) (*)</label>
            <input type="password" name="new_password" class="form-control" required minlength="6">
          </div>
          <div class="form-group">
            <label>Nhập lại mật khẩu mới (*)</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-red">Cập nhật mật khẩu</button>
        </form>
      </section>
    </div>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

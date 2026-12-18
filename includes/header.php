<?php
$activePage = $activePage ?? '';
$pageTitle  = $pageTitle ?? 'Shop Cầu Lông - Cửa Hàng Cầu Lông Số 1 Việt Nam';
$user       = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="header" id="site-header">
    <a href="index.php" class="logo">
      <i class="ri-ping-pong-line logo-icon"></i>
      <span>Shop Cầu Lông</span>
    </a>

    <button type="button" class="mobile-menu-btn" id="mobile-menu-toggle" aria-label="Mở menu">
      <i class="ri-menu-line"></i>
    </button>

    <nav class="nav-left">
      <ul class="nav-left-list">
        <li class="nav-left-item">
          <a href="index.php" class="nav-left-link <?= $activePage === 'home' ? 'active' : '' ?>">Trang chủ</a>
        </li>
        <li class="nav-left-item">
          <a href="san-pham.php" class="nav-left-link <?= $activePage === 'products' ? 'active' : '' ?>">Sản phẩm <i class="ri-arrow-down-s-line"></i></a>
          <div class="dropdown-menu">
            <a href="san-pham.php?category=<?= urlencode('Vợt cầu lông') ?>">Vợt Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Giày cầu lông') ?>">Giày Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Áo cầu lông') ?>">Áo Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Quần cầu lông') ?>">Quần Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Váy cầu lông') ?>">Váy Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Túi cầu lông') ?>">Túi Vợt Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Phụ kiện cầu lông') ?>">Phụ Kiện Cầu Lông</a>
            <a href="san-pham.php?category=<?= urlencode('Ống cầu lông') ?>">Ống Cầu Lông</a>
          </div>
        </li>
        <li class="nav-left-item">
          <a href="index.php#san-pham-cau-long" class="nav-left-link">Tin tức</a>
        </li>
      </ul>
    </nav>

    <div class="search-box">
      <form action="san-pham.php" method="get" autocomplete="off">
        <input type="text" id="main-search-input" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm kiếm sản phẩm...">
        <button type="submit" aria-label="Tìm kiếm"><i class="ri-search-line"></i></button>
      </form>
      <div id="search-suggestions" class="search-suggestions"></div>
    </div>

    <nav class="nav-right">
      <ul class="nav-right-list">
        <li class="nav-right-item">
          <a href="tai-khoan.php" class="nav-right-link">
            <i class="ri-user-line"></i> <?= $user ? e($user['name']) : 'Tài khoản' ?> <i class="ri-arrow-down-s-line"></i>
          </a>
          <div class="dropdown-menu">
            <?php if ($user): ?>
              <a href="tai-khoan.php">Thông tin tài khoản</a>
              <a href="tai-khoan.php?logout=1">Đăng xuất</a>
            <?php else: ?>
              <a href="tai-khoan.php#dang-nhap">Đăng nhập</a>
              <a href="tai-khoan.php#dang-ky">Đăng ký</a>
            <?php endif; ?>
            <a href="admin.php">Quản trị (Admin)</a>
          </div>
        </li>
        <li class="nav-right-item">
          <a href="gio-hang.php" class="nav-right-link">
            <i class="ri-shopping-cart-2-line"></i> Giỏ hàng <span class="cart-count"><?= cart_count() ?></span> <i class="ri-arrow-down-s-line"></i>
          </a>
        </li>
        <li class="nav-right-item">
          <a href="tai-khoan.php#tra-cuu" class="nav-right-link">
            <i class="ri-file-list-3-line"></i> Tra cứu đơn hàng <i class="ri-arrow-down-s-line"></i>
          </a>
          <div class="dropdown-menu">
            <a href="tai-khoan.php#tra-cuu">Kiểm tra đơn hàng</a>
            <a href="tai-khoan.php#bao-hanh">Kiểm tra bảo hành</a>
          </div>
        </li>
      </ul>
    </nav>
  </header>

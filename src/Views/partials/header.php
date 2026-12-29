<?php
$activePage = $activePage ?? '';
$pageTitle  = $pageTitle ?? 'Shop Cầu Lông - Cửa Hàng Cầu Lông Số 1 Việt Nam';
$role       = $_SESSION['role'] ?? '';
$user       = $_SESSION['user'] ?? null;
$adminUser  = $_SESSION['admin'] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="assets/images/logo-shop.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="header" id="site-header">
    <a href="index.php" class="logo">
      <img src="assets/images/logo-shop.svg" alt="Shop Cầu Lông" class="logo-img">
      <span class="logo-text">
        <strong>Shop <em>Cầu Lông</em></strong>
        <small>BADMINTON SPORTS</small>
      </span>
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
          <a href="tin-tuc.php" class="nav-left-link <?= $activePage === 'news' ? 'active' : '' ?>">Tin tức</a>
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
          <?php if ($role === 'admin' && $adminUser): ?>
            <a href="admin.php" class="nav-right-link" style="color: var(--accent-red);">
              <i class="ri-shield-user-line"></i> Admin (<?= e($adminUser['username']) ?>) <i class="ri-arrow-down-s-line"></i>
            </a>
            <div class="dropdown-menu">
              <a href="admin.php">Trang quản trị (Admin)</a>
              <a href="admin.php?logout=1">Đăng xuất</a>
            </div>
          <?php elseif ($role === 'customer' && $user): ?>
            <a href="tai-khoan.php" class="nav-right-link">
              <i class="ri-user-line"></i> <?= e($user['name']) ?> <i class="ri-arrow-down-s-line"></i>
            </a>
            <div class="dropdown-menu">
              <a href="tai-khoan.php">Thông tin tài khoản</a>
              <a href="tra-cuu-don-hang.php">Đơn hàng của tôi</a>
              <a href="tai-khoan.php?logout=1">Đăng xuất</a>
            </div>
          <?php else: ?>
            <a href="dang-nhap.php" class="nav-right-link">
              <i class="ri-user-line"></i> Tài khoản <i class="ri-arrow-down-s-line"></i>
            </a>
            <div class="dropdown-menu">
              <a href="dang-nhap.php">Đăng nhập</a>
              <a href="dang-ky.php">Đăng ký</a>
            </div>
          <?php endif; ?>
        </li>
        <li class="nav-right-item">
          <a href="gio-hang.php" class="nav-right-link">
            <i class="ri-shopping-cart-2-line"></i> Giỏ hàng <span id="header-cart-count" class="cart-count"><?= cart_count() ?></span> <i class="ri-arrow-down-s-line"></i>
          </a>
        </li>
        <li class="nav-right-item">
          <a href="tra-cuu-don-hang.php" class="nav-right-link">
            <i class="ri-file-list-3-line"></i> Tra cứu đơn hàng <i class="ri-arrow-down-s-line"></i>
          </a>
          <div class="dropdown-menu">
            <a href="tra-cuu-don-hang.php">Tra cứu đơn hàng</a>
            <a href="kiem-tra-bao-hanh.php">Kiểm tra bảo hành</a>
          </div>
        </li>
      </ul>
    </nav>
  </header>

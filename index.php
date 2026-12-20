<?php
require_once __DIR__ . '/connect.php';

$activePage = 'home';
$pageTitle  = 'Shop Cầu Lông - Cửa Hàng Cầu Lông Số 1 Việt Nam';

// Lấy danh mục đang chọn ở thanh tab (mặc định: Tất cả)
$selectedTab = trim((string)($_GET['tab'] ?? ''));

if ($selectedTab !== '') {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE category = :cat ORDER BY id DESC LIMIT 8');
    $stmt->execute([':cat' => $selectedTab]);
} else {
    $stmt = $pdo->query('SELECT * FROM products ORDER BY id DESC LIMIT 8');
}
$products = $stmt->fetchAll();

$tabs = [
    ''              => 'Tất cả',
    'Vợt cầu lông'  => 'Vợt Cầu Lông',
    'Giày cầu lông' => 'Giày Cầu Lông',
    'Áo cầu lông'   => 'Áo Cầu Lông',
    'Váy cầu lông'  => 'Váy cầu lông',
    'Quần cầu lông' => 'Quần Cầu Lông',
];

require __DIR__ . '/includes/header.php';
?>

<main>
  <!-- HERO BANNER SLIDER CHẠY TỰ ĐỘNG (4 ẢNH CHÍNH HÃNG) -->
  <section class="hero-slider" id="hero-slider">
    <div class="hero-slides">
      <div class="hero-slide active" style="background-image: url('assets/images/banners/banner-5.webp');">
        <div class="hero-content">
          <h1>CỬA HÀNG CẦU LÔNG SỐ 1 VIỆT NAM</h1>
          <p>Bộ sưu tập Yonex Viktor Axelsen mới nhất 2026<br>Chuyên nghiệp từ cây vợt đến đôi giày — Đồng hành cùng đam mê</p>
          <div class="hero-buttons">
            <a href="san-pham.php" class="btn-hero-green">MUA NGAY</a>
            <a href="#san-pham-cau-long" class="btn-hero-outline">KHÁM PHÁ THÊM</a>
          </div>
        </div>
      </div>

      <div class="hero-slide" style="background-image: url('assets/images/banners/banner-6.webp');">
        <div class="hero-content">
          <h2>YONEX ASTROX SERIES CHÍNH HÃNG</h2>
          <p>Sức mạnh tấn công đỉnh cao, đan vợt chuẩn kỹ thuật<br>Bảo hành điện tử theo mã Seri lên đến 12 tháng</p>
          <div class="hero-buttons">
            <a href="san-pham.php?brand=Yonex" class="btn-hero-green">XEM VỢT YONEX</a>
            <a href="kiem-tra-bao-hanh.php" class="btn-hero-outline">KIỂM TRA BẢO HÀNH</a>
          </div>
        </div>
      </div>

      <div class="hero-slide" style="background-image: url('assets/images/banners/banner-3.webp');">
        <div class="hero-content">
          <h2>BỘ SƯU TẬP PHIÊN BẢN GIỚI HẠN 2026</h2>
          <p>Vợt, Giày, Balo &amp; Phụ kiện chính hãng Yonex, Victor, Li-Ning, Mizuno<br>Thanh toán QR tự động nhanh chóng — Giao hàng toàn quốc</p>
          <div class="hero-buttons">
            <a href="san-pham.php?category=<?= urlencode('Vợt cầu lông') ?>" class="btn-hero-green">XEM VỢT MỚI</a>
            <a href="san-pham.php?category=<?= urlencode('Giày cầu lông') ?>" class="btn-hero-outline">XEM GIÀY CẦU LÔNG</a>
          </div>
        </div>
      </div>

      <div class="hero-slide" style="background-image: url('assets/images/banners/banner-4.webp');">
        <div class="hero-content">
          <h2>ĐỒNG HÀNH CÙNG ĐAM MÊ CẦU LÔNG</h2>
          <p>Hơn 160+ mẫu mã cập nhật liên tục từ các thương hiệu hàng đầu<br>Miễn phí vận chuyển cho đơn hàng từ 2.000.000đ</p>
          <div class="hero-buttons">
            <a href="san-pham.php" class="btn-hero-green">MUA SẮM NGAY</a>
            <a href="tra-cuu-don-hang.php" class="btn-hero-outline">TRA CỨU ĐƠN HÀNG</a>
          </div>
        </div>
      </div>
    </div>

    <button type="button" class="slider-arrow slider-prev" aria-label="Slide trước"><i class="ri-arrow-left-s-line"></i></button>
    <button type="button" class="slider-arrow slider-next" aria-label="Slide tiếp theo"><i class="ri-arrow-right-s-line"></i></button>

    <div class="slider-dots">
      <button type="button" class="slider-dot active" aria-label="Slide 1"></button>
      <button type="button" class="slider-dot" aria-label="Slide 2"></button>
      <button type="button" class="slider-dot" aria-label="Slide 3"></button>
      <button type="button" class="slider-dot" aria-label="Slide 4"></button>
    </div>
  </section>

  <!-- 4 THẺ CAM KẾT -->
  <section class="policy-section">
    <div class="container">
      <div class="policy-grid">
        <div class="policy-card">
          <i class="ri-truck-line"></i>
          <p><span class="policy-highlight">Vận chuyển TOÀN QUỐC</span><br>Thanh toán khi nhận hàng</p>
        </div>
        <div class="policy-card">
          <i class="ri-shield-check-line"></i>
          <p><span class="policy-highlight">Bảo đảm CHẤT LƯỢNG</span><br>Sản phẩm bảo đảm chất lượng.</p>
        </div>
        <div class="policy-card">
          <i class="ri-bank-card-line"></i>
          <p><span class="policy-highlight">Tiến hành THANH TOÁN</span><br>Với nhiều <span class="policy-highlight">PHƯƠNG THỨC</span></p>
        </div>
        <div class="policy-card">
          <i class="ri-loop-left-line"></i>
          <p><span class="policy-highlight">Đổi sản phẩm MỚI</span><br>nếu sản phẩm lỗi</p>
        </div>
      </div>
    </div>
  </section>

  <!-- TABS LỌC & LƯỚI SẢN PHẨM ĐỌC TRỰC TIẾP TỪ MYSQL -->
  <section class="products-showcase" id="danh-sach-noi-bat">
    <div class="container">
      <div class="filter-tabs">
        <?php foreach ($tabs as $catValue => $label): ?>
          <?php $href = $catValue === '' ? 'index.php#danh-sach-noi-bat' : 'index.php?tab=' . urlencode($catValue) . '#danh-sach-noi-bat'; ?>
          <a href="<?= e($href) ?>"
             class="filter-tab js-home-tab <?= $selectedTab === $catValue ? 'active' : '' ?>"
             data-category="<?= e($catValue) ?>">
            <?= e($label) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="product-grid" id="home-product-grid">
        <?php if (empty($products)): ?>
          <div class="card-box" style="grid-column: 1 / -1; text-align: center; color: var(--text-muted);">
            Chưa có sản phẩm trong danh mục này.
          </div>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <article class="product-card">
              <a href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>">
                <div class="product-thumb">
                  <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                </div>
                <h3 class="product-name"><?= e($p['name']) ?></h3>
                <div class="product-price"><?= vnd($p['price']) ?></div>
              </a>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div style="text-align: center; margin-top: 26px;">
        <a id="home-view-all-btn" href="san-pham.php<?= $selectedTab !== '' ? '?category=' . urlencode($selectedTab) : '' ?>" class="btn btn-red">
          Xem tất cả sản phẩm <i class="ri-arrow-right-line"></i>
        </a>
      </div>
    </div>
  </section>

  <!-- LƯỚI 8 DANH MỤC "SẢN PHẨM CẦU LÔNG" -->
  <section id="san-pham-cau-long" class="category-section">
    <div class="container">
      <div class="section-heading">
        <h2>Sản phẩm <span>cầu lông</span></h2>
      </div>

      <div class="category-grid">
        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Vợt cầu lông') ?>">
            <img src="assets/images/hinh-anh-vot-cau-long1.png" alt="Vợt Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">VỢT CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Giày cầu lông') ?>">
            <img src="assets/images/giày-cầu-lông-bs-560-lite-cho-nữ-xanh-da-trời-perfly-8651367.avif" alt="Giày Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">GIÀY CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Áo cầu lông') ?>">
            <img src="https://contents.mediadecathlon.com/p2586195/k$e8427e41387943b0ed95a5b3deac2f04/%C3%A1o-thun-c%E1%BA%A7u-l%C3%B4ng-nam-lite-560-xanh-navy-cam-perfly-8806696.jpg?f=1920x0&format=auto" alt="Áo Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">ÁO CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Quần cầu lông') ?>">
            <img src="assets/images/quần-short-cầu-lông-nam-thoáng-khí-560-xanh-dương-perfly-8647962.avif" alt="Quần Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">QUẦN CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Váy cầu lông') ?>">
            <img src="assets/images/váy-cầu-lông-nữ-thoáng-mát-lite-560-hồng-perfly-8854171.avif" alt="Váy Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">VÁY CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Túi cầu lông') ?>">
            <img src="assets/images/túi-thể-thao-35l-essential-đen-xanh-dương-kipsta-8580096.avif" alt="Túi Vợt Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">TÚI VỢT CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Phụ kiện cầu lông') ?>">
            <img src="assets/images/phukiencaulong.png" alt="Phụ Kiện Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">PHỤ KIỆN CẦU LÔNG</div>
          </a>
        </div>

        <div class="category-card">
          <a href="san-pham.php?category=<?= urlencode('Ống cầu lông') ?>">
            <img src="assets/images/ong_cau_long_pronex_02ca9b63fb99425293ab1a114d5d8362_fff64ac318d94b439c8e7a25dd013651_master.webp" alt="Ống Cầu Lông" class="category-image">
            <div class="category-overlay"></div>
            <div class="category-title">ỐNG CẦU LÔNG</div>
          </a>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

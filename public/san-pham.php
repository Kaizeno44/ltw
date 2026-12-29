<?php
require_once dirname(__DIR__) . '/config/connect.php';

$activePage = 'products';
$category   = trim((string)($_GET['category'] ?? ''));
$brand      = trim((string)($_GET['brand'] ?? ''));
$series     = trim((string)($_GET['series'] ?? ''));
$q          = trim((string)($_GET['q'] ?? ''));
$priceRange = trim((string)($_GET['price_range'] ?? ''));
$sort       = trim((string)($_GET['sort'] ?? 'newest'));

// Danh sách các mốc giá kiểu ShopVNB
$priceRanges = [
    'under_500' => ['label' => 'Giá dưới 500.000đ', 'min' => 0,       'max' => 499999],
    '500_1000'  => ['label' => '500.000đ - 1 triệu', 'min' => 500000,  'max' => 1000000],
    '1000_2000' => ['label' => '1 - 2 triệu',        'min' => 1000000, 'max' => 2000000],
    '2000_3000' => ['label' => '2 - 3 triệu',        'min' => 2000000, 'max' => 3000000],
    'over_3000' => ['label' => 'Giá trên 3 triệu',   'min' => 3000001, 'max' => null],
];

// 6 thương hiệu lớn (bấm logo nào lọc đầy đủ 100% sản phẩm của hãng đó từ MySQL)
$brandLogos = [
    ['key' => 'Yonex',  'wordmark' => 'YONEX',   'sub' => 'Japan Flagship'],
    ['key' => 'Victor', 'wordmark' => 'VICTOR',  'sub' => 'Ready To Win'],
    ['key' => 'Lining', 'wordmark' => 'LI-NING', 'sub' => 'Anything Is Possible'],
    ['key' => 'Mizuno', 'wordmark' => 'MIZUNO',  'sub' => 'Reach Beyond'],
    ['key' => 'Taro',   'wordmark' => 'TARO',    'sub' => 'Badminton Gear'],
    ['key' => 'Kumpoo', 'wordmark' => 'KUMPOO',  'sub' => 'Power Control'],
];

// Lấy danh sách danh mục & thương hiệu thật từ MySQL (bỏ thương hiệu test "Shop Cầu Lông")
$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);
$brands     = $pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> '' AND brand <> 'Shop Cầu Lông' ORDER BY brand ASC")->fetchAll(PDO::FETCH_COLUMN);

// Xây dựng câu truy vấn lọc động (PDO Prepared Statements)
$where = ['1 = 1'];
$bind  = [];

if ($category !== '') {
    $where[] = 'category = :cat';
    $bind[':cat'] = $category;
}
if ($brand !== '') {
    $where[] = 'brand = :brand';
    $bind[':brand'] = $brand;
}
if ($series !== '') {
    $where[] = 'name LIKE :series_kw';
    $bind[':series_kw'] = '%' . $series . '%';
}
if ($q !== '') {
    $where[] = '(name LIKE :q1 OR sku LIKE :q2 OR brand LIKE :q3)';
    $kw = '%' . $q . '%';
    $bind[':q1'] = $kw;
    $bind[':q2'] = $kw;
    $bind[':q3'] = $kw;
}
if ($priceRange !== '' && isset($priceRanges[$priceRange])) {
    $r = $priceRanges[$priceRange];
    if ($r['min'] !== null) {
        $where[] = 'price >= :min_p';
        $bind[':min_p'] = $r['min'];
    }
    if ($r['max'] !== null) {
        $where[] = 'price <= :max_p';
        $bind[':max_p'] = $r['max'];
    }
}

$orderBy = match ($sort) {
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'name_asc'   => 'name ASC',
    default      => 'id DESC',
};

$whereSql = implode(' AND ', $where);

// Phân trang 12 sản phẩm / trang
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE {$whereSql}");
$countStmt->execute($bind);
$totalItems = (int)$countStmt->fetchColumn();

$perPage    = 12;
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$page       = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset     = ($page - 1) * $perPage;

$sql = "SELECT * FROM products WHERE {$whereSql} ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($bind);
$products = $stmt->fetchAll();

// Hàm tạo URL giữ nguyên các bộ lọc đang chọn
$buildUrl = function (array $overrides = []) use ($q, $category, $brand, $series, $priceRange, $sort): string {
    $params = array_merge([
        'q'           => $q,
        'category'    => $category,
        'brand'       => $brand,
        'series'      => $series,
        'price_range' => $priceRange,
        'sort'        => $sort !== 'newest' ? $sort : '',
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return 'san-pham.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

// Tiêu đề hiển thị trên toolbar
$headingParts = [];
if ($category !== '') $headingParts[] = $category;
if ($brand !== '') $headingParts[] = $brand;
if ($series !== '') $headingParts[] = 'Dòng ' . $series;
$toolbarTitle = !empty($headingParts) ? implode(' - ', $headingParts) : ($q !== '' ? 'Tìm kiếm: ' . $q : 'Tất cả sản phẩm');
$pageTitle    = $toolbarTitle . ' - Shop Cầu Lông';

require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a>
      <?php if ($category !== ''): ?>
        / <a href="<?= e($buildUrl(['brand' => '', 'series' => '', 'page' => ''])) ?>"><?= e($category) ?></a>
      <?php endif; ?>
      <?php if ($brand !== ''): ?>
        / <a href="<?= e($buildUrl(['series' => '', 'page' => ''])) ?>"><?= e($brand) ?></a>
      <?php endif; ?>
      <?php if ($series !== ''): ?>
        / <strong>Dòng <?= e($series) ?></strong>
      <?php elseif ($category === '' && $brand === ''): ?>
        / <strong>Tất cả sản phẩm</strong>
      <?php endif; ?>
    </div>

    <div class="shop-layout">
      <!-- SIDEBAR LỌC BÊN TRÁI (KIỂU SHOPVNB) -->
      <aside class="shop-sidebar">
        <form id="sidebar-filter-form" action="san-pham.php" method="get">
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($series !== ''): ?><input type="hidden" name="series" value="<?= e($series) ?>"><?php endif; ?>
          <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>

          <!-- 1. Chọn mức giá -->
          <div class="filter-block">
            <div class="filter-heading">Chọn mức giá</div>
            <div class="filter-list">
              <label class="filter-option <?= $priceRange === '' ? 'active' : '' ?>">
                <input type="radio" name="price_range" value="" <?= $priceRange === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                <span>Tất cả mức giá</span>
              </label>
              <?php foreach ($priceRanges as $key => $info): ?>
                <label class="filter-option <?= $priceRange === $key ? 'active' : '' ?>">
                  <input type="radio" name="price_range" value="<?= e($key) ?>" <?= $priceRange === $key ? 'checked' : '' ?> onchange="this.form.submit()">
                  <span><?= e($info['label']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 2. Danh mục sản phẩm -->
          <div class="filter-block">
            <div class="filter-heading">Danh mục</div>
            <div class="filter-list">
              <label class="filter-option <?= $category === '' ? 'active' : '' ?>">
                <input type="radio" name="category" value="" <?= $category === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                <span>Tất cả danh mục</span>
              </label>
              <?php foreach ($categories as $c): ?>
                <label class="filter-option <?= $category === $c ? 'active' : '' ?>">
                  <input type="radio" name="category" value="<?= e($c) ?>" <?= $category === $c ? 'checked' : '' ?> onchange="this.form.submit()">
                  <span><?= e($c) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 3. Thương hiệu -->
          <div class="filter-block">
            <div class="filter-heading">Thương hiệu</div>
            <div class="filter-list">
              <label class="filter-option <?= $brand === '' ? 'active' : '' ?>">
                <input type="radio" name="brand" value="" <?= $brand === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                <span>Tất cả thương hiệu</span>
              </label>
              <?php foreach ($brands as $b): ?>
                <label class="filter-option <?= $brand === $b ? 'active' : '' ?>">
                  <input type="radio" name="brand" value="<?= e($b) ?>" <?= $brand === $b ? 'checked' : '' ?> onchange="this.form.submit()">
                  <span><?= e($b) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if ($category !== '' || $brand !== '' || $series !== '' || $priceRange !== '' || $q !== ''): ?>
            <a href="san-pham.php" class="btn btn-outline" style="width: 100%; margin-top: 4px; color: var(--accent-red); border-color: var(--accent-red);">
              <i class="ri-refresh-line"></i> Xóa tất cả bộ lọc
            </a>
          <?php endif; ?>
        </form>
      </aside>

      <!-- CỘT PHẢI: 6 LOGO DÒNG SẢN PHẨM + THANH SẮP XẾP + LƯỚI SẢN PHẨM -->
      <section>
        <!-- 6 ô logo thương hiệu bấm lọc đầy đủ toàn bộ sản phẩm của hãng -->
        <div class="series-logo-grid">
          <?php foreach ($brandLogos as $bl):
            $isActive = strcasecmp($brand, $bl['key']) === 0;
            $href = $isActive
              ? $buildUrl(['brand' => '', 'page' => ''])
              : $buildUrl(['brand' => $bl['key'], 'series' => '', 'page' => '']);
          ?>
            <a href="<?= e($href) ?>" class="series-logo-card <?= $isActive ? 'active' : '' ?>" title="Xem tất cả sản phẩm hãng <?= e($bl['wordmark']) ?>">
              <span class="series-wordmark"><?= e($bl['wordmark']) ?></span>
              <span class="series-brand-sub"><?= e($bl['sub']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- Thanh tiêu đề + Sắp xếp -->
        <div class="shop-toolbar">
          <div class="shop-toolbar-title">
            <?= e($toolbarTitle) ?>
            <span style="font-size: 13px; font-weight: 500; color: var(--text-muted); text-transform: none; margin-left: 6px;">
              (<?= $totalItems ?> sản phẩm — Trang <?= $page ?>/<?= $totalPages ?>)
            </span>
          </div>

          <form action="san-pham.php" method="get" style="display: flex; align-items: center; gap: 8px;">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
            <?php if ($brand !== ''): ?><input type="hidden" name="brand" value="<?= e($brand) ?>"><?php endif; ?>
            <?php if ($series !== ''): ?><input type="hidden" name="series" value="<?= e($series) ?>"><?php endif; ?>
            <?php if ($priceRange !== ''): ?><input type="hidden" name="price_range" value="<?= e($priceRange) ?>"><?php endif; ?>
            <label for="sort-select" style="font-size: 13.5px; color: var(--text-muted); font-weight: 600;">
              <i class="ri-arrow-up-down-line"></i> Sắp xếp:
            </label>
            <select id="sort-select" name="sort" class="form-control" style="width: auto; padding: 6px 12px;" onchange="this.form.submit()">
              <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mặc định (Mới nhất)</option>
              <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
              <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
              <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A → Z</option>
            </select>
          </form>
        </div>

        <!-- Lưới sản phẩm -->
        <div class="product-grid">
          <?php if (empty($products)): ?>
            <div class="card-box" style="grid-column: 1 / -1; text-align: center; padding: 48px 20px; color: var(--text-muted);">
              <p style="margin-bottom: 14px;">Không tìm thấy sản phẩm nào khớp với bộ lọc hiện tại.</p>
              <a href="san-pham.php" class="btn btn-red">Xem tất cả sản phẩm</a>
            </div>
          <?php else: ?>
            <?php foreach ($products as $p):
              $price    = (float)$p['price'];
              $oldPrice = (float)($p['old_price'] ?? 0);
              $discount = $oldPrice > $price ? (int)round((($oldPrice - $price) / $oldPrice) * 100) : 0;
            ?>
              <article class="product-card">
                <?php if ($discount > 0): ?>
                  <span class="discount-badge">-<?= $discount ?>%</span>
                <?php endif; ?>
                <a href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>">
                  <div class="product-thumb">
                    <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                  </div>
                  <h3 class="product-name"><?= e($p['name']) ?></h3>
                  <div class="product-price"><?= vnd($price) ?></div>
                  <?php if ($oldPrice > $price): ?>
                    <div class="product-old-price"><?= vnd($oldPrice) ?></div>
                  <?php endif; ?>
                </a>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Thanh phân trang -->
        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Phân trang sản phẩm">
            <?php if ($page > 1): ?>
              <a href="<?= e($buildUrl(['page' => $page - 1])) ?>" class="page-link">&laquo; Trước</a>
            <?php else: ?>
              <span class="page-link disabled">&laquo; Trước</span>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);
            if ($start > 1):
            ?>
              <a href="<?= e($buildUrl(['page' => 1])) ?>" class="page-link">1</a>
              <?php if ($start > 2): ?><span class="page-dots">...</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
              <a href="<?= e($buildUrl(['page' => $i])) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
              <?php if ($end < $totalPages - 1): ?><span class="page-dots">...</span><?php endif; ?>
              <a href="<?= e($buildUrl(['page' => $totalPages])) ?>" class="page-link"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
              <a href="<?= e($buildUrl(['page' => $page + 1])) ?>" class="page-link">Sau &raquo;</a>
            <?php else: ?>
              <span class="page-link disabled">Sau &raquo;</span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

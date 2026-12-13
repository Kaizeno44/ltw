<?php
require_once __DIR__ . '/connect.php';

$activePage = 'products';
$category   = trim((string)($_GET['category'] ?? ''));
$brand      = trim((string)($_GET['brand'] ?? ''));
$q          = trim((string)($_GET['q'] ?? ''));
$minPrice   = trim((string)($_GET['min_price'] ?? ''));
$maxPrice   = trim((string)($_GET['max_price'] ?? ''));
$sort       = trim((string)($_GET['sort'] ?? 'newest'));

$pageTitle = ($category !== '' ? $category : 'Tất cả sản phẩm') . ' - Shop Cầu Lông';

// Lấy danh sách danh mục & thương hiệu từ MySQL
$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);
$brands     = $pdo->query('SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> "" ORDER BY brand ASC')->fetchAll(PDO::FETCH_COLUMN);

// Truy vấn lọc sản phẩm từ MySQL (Prepared Statements)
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
if ($q !== '') {
    $where[] = '(name LIKE :q1 OR sku LIKE :q2 OR brand LIKE :q3)';
    $kw = '%' . $q . '%';
    $bind[':q1'] = $kw;
    $bind[':q2'] = $kw;
    $bind[':q3'] = $kw;
}
if ($minPrice !== '') {
    $where[] = 'price >= :min_p';
    $bind[':min_p'] = (float)$minPrice;
}
if ($maxPrice !== '') {
    $where[] = 'price <= :max_p';
    $bind[':max_p'] = (float)$maxPrice;
}

$orderBy = match ($sort) {
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'name_asc'   => 'name ASC',
    default      => 'id DESC',
};

$sql = 'SELECT * FROM products WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;
$stmt = $pdo->prepare($sql);
$stmt->execute($bind);
$products = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong><?= e($category !== '' ? $category : 'Tất cả sản phẩm') ?></strong>
      (Tìm thấy <strong><?= count($products) ?></strong> sản phẩm từ MySQL)
    </div>

    <!-- Bộ lọc -->
    <section class="card-box">
      <form action="san-pham.php" method="get" class="form-grid">
        <div class="form-group">
          <label for="f-q">Từ khóa</label>
          <input type="text" id="f-q" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Tên sản phẩm, mã SKU...">
        </div>
        <div class="form-group">
          <label for="f-cat">Danh mục</label>
          <select id="f-cat" name="category" class="form-control">
            <option value="">-- Tất cả danh mục --</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="f-brand">Thương hiệu</label>
          <select id="f-brand" name="brand" class="form-control">
            <option value="">-- Tất cả thương hiệu --</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= e($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="f-sort">Sắp xếp</label>
          <select id="f-sort" name="sort" class="form-control">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mặc định</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A → Z</option>
          </select>
        </div>
        <div class="form-group">
          <label for="f-min">Giá từ (VNĐ)</label>
          <input type="number" id="f-min" name="min_price" value="<?= e($minPrice) ?>" class="form-control" placeholder="0" step="50000" min="0">
        </div>
        <div class="form-group">
          <label for="f-max">Đến giá (VNĐ)</label>
          <input type="number" id="f-max" name="max_price" value="<?= e($maxPrice) ?>" class="form-control" placeholder="10000000" step="50000" min="0">
        </div>
        <div>
          <button type="submit" class="btn btn-red"><i class="ri-filter-3-line"></i> Lọc sản phẩm</button>
          <a href="san-pham.php" class="btn btn-outline">Đặt lại</a>
        </div>
      </form>
    </section>

    <!-- Lưới sản phẩm -->
    <div class="product-grid">
      <?php if (empty($products)): ?>
        <div class="card-box" style="grid-column: 1 / -1; text-align: center; padding: 40px; color: var(--text-muted);">
          Không tìm thấy sản phẩm nào khớp với tiêu chí lọc.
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
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once dirname(__DIR__) . '/config/connect.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: san-pham.php');
    exit;
}

// Xử lý gửi đánh giá vào bảng reviews (MySQL)
$reviewMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    $userName = trim((string)($_POST['user_name'] ?? ''));
    $rating   = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $content  = trim((string)($_POST['content'] ?? ''));

    if ($userName !== '' && mb_strlen($content) >= 3) {
        $ins = $pdo->prepare('INSERT INTO reviews (product_id, user_name, rating, content) VALUES (:pid, :name, :rating, :content)');
        $ins->execute([
            ':pid'     => $id,
            ':name'    => $userName,
            ':rating'  => $rating,
            ':content' => $content,
        ]);
        $reviewMsg = 'Cảm ơn bạn đã gửi đánh giá sản phẩm!';
    }
}

// Tự động nạp 1–2 đánh giá chân thực cho mọi sản phẩm chưa có đánh giá trong MySQL
ProductRepository::ensureReviewsSeeded($pdo);

$rvStmt = $pdo->prepare('SELECT * FROM reviews WHERE product_id = :pid ORDER BY created_at DESC');
$rvStmt->execute([':pid' => $id]);
$reviews = $rvStmt->fetchAll();

$avgRating = 0.0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

$relStmt = $pdo->prepare('SELECT * FROM products WHERE category = :cat AND id <> :id ORDER BY RAND() LIMIT 4');
$relStmt->execute([':cat' => $product['category'], ':id' => $id]);
$related = $relStmt->fetchAll();

// Tải thư viện nhiều ảnh từ bảng product_images (nếu bảng đã tồn tại)
$galleryImages = [$product['image']];
try {
    $gStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = :pid ORDER BY id ASC');
    $gStmt->execute([':pid' => $id]);
    foreach ($gStmt->fetchAll(PDO::FETCH_COLUMN) as $imgPath) {
        if (!in_array($imgPath, $galleryImages, true)) {
            $galleryImages[] = $imgPath;
        }
    }
} catch (PDOException $e) {
    // Bảng product_images sẽ được tạo tự động khi vào Admin
}

$activePage = 'products';
$pageTitle  = $product['name'] . ' - Shop Cầu Lông';

require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> /
      <a href="san-pham.php?category=<?= urlencode($product['category']) ?>"><?= e($product['category']) ?></a> /
      <strong><?= e($product['name']) ?></strong>
    </div>

    <section class="card-box detail-grid">
      <div>
        <div class="detail-image-box">
          <img id="main-product-image" src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
        </div>
        <?php if (count($galleryImages) > 1): ?>
          <div class="gallery-thumbs">
            <?php foreach ($galleryImages as $idx => $gImg): ?>
              <button type="button" class="gallery-thumb <?= $idx === 0 ? 'active' : '' ?>"
                      onclick="document.getElementById('main-product-image').src='<?= e($gImg) ?>'; document.querySelectorAll('.gallery-thumb').forEach(b=>b.classList.remove('active')); this.classList.add('active');">
                <img src="<?= e($gImg) ?>" alt="Ảnh <?= $idx + 1 ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div>
        <h1 style="font-size: 24px; color: var(--nav-blue); margin-bottom: 8px;"><?= e($product['name']) ?></h1>
        <p style="font-size: 14px; color: var(--text-muted);">
          Mã SKU: <strong><?= e($product['sku']) ?></strong> &nbsp;|&nbsp;
          Thương hiệu: <strong><?= e($product['brand']) ?></strong> &nbsp;|&nbsp;
          Bảo hành: <strong><?= e($product['warranty'] ?: '12 tháng') ?></strong> &nbsp;|&nbsp;
          Kho: <strong style="color: var(--accent-green-dark);"><?= (int)$product['stock'] > 0 ? 'Còn ' . (int)$product['stock'] : 'Hết hàng' ?></strong>
        </p>

        <div class="detail-price">
          <?= vnd($product['price']) ?>
          <?php if ((float)$product['old_price'] > (float)$product['price']): ?>
            <del><?= vnd($product['old_price']) ?></del>
          <?php endif; ?>
        </div>

        <?php if (!empty($product['promotion']) && $product['promotion'] !== 'Không có ưu đãi'): ?>
          <div class="promo-note">
            <i class="ri-gift-line"></i> <strong>Ưu đãi:</strong> <?= e($product['promotion']) ?>
          </div>
        <?php endif; ?>

        <div class="rich-content" style="font-size: 14.5px; color: #334155; margin-bottom: 18px;">
          <?= sanitize_html($product['description']) ?>
        </div>

        <form action="gio-hang.php" method="post" class="js-ajax-cart-form">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

          <?php $sizeCfg = product_size_options((string)$product['category']); ?>
          <div class="size-selector-group">
            <div class="size-selector-label"><?= e($sizeCfg['label']) ?>:</div>
            <div class="size-pills">
              <?php foreach ($sizeCfg['options'] as $idx => $opt): ?>
                <label class="size-pill">
                  <input type="radio" name="size" value="<?= e($opt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                  <span><?= e($opt) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <?php if ($sizeCfg['hint'] !== ''): ?>
              <div class="size-selector-hint"><i class="ri-information-line"></i> <?= e($sizeCfg['hint']) ?></div>
            <?php endif; ?>
          </div>

          <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <label for="qty" style="font-weight: 600;">Số lượng:</label>
            <div class="qty-control">
              <button type="button" class="qty-btn js-qty-minus">−</button>
              <input type="number" id="qty" name="quantity" value="1" min="1" max="<?= max(1, (int)$product['stock']) ?>">
              <button type="button" class="qty-btn js-qty-plus">+</button>
            </div>
            <button type="submit" class="btn btn-red"><i class="ri-shopping-cart-2-line"></i> Thêm vào giỏ hàng</button>
          </div>
        </form>
      </div>
    </section>

    <!-- Thông số kỹ thuật -->
    <section class="card-box">
      <h2 style="font-size: 20px; color: var(--nav-blue); margin-bottom: 14px;">Thông số kỹ thuật</h2>
      <p style="font-size: 14.5px; color: #334155;"><?= nl2br(e($product['specs'])) ?></p>
    </section>

    <!-- Đánh giá -->
    <section class="card-box">
      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
        <h2 style="font-size: 20px; color: var(--nav-blue); margin: 0;">Đánh giá từ khách hàng (<?= count($reviews) ?>)</h2>
        <?php if ($avgRating > 0): ?>
          <div style="font-size: 15px; font-weight: 700; color: #b45309; background: #fef3c7; padding: 5px 12px; border-radius: 999px;">
            ★ <?= number_format($avgRating, 1) ?> / 5.0 (<?= count($reviews) ?> đánh giá)
          </div>
        <?php endif; ?>
      </div>

      <?php if ($reviewMsg !== ''): ?>
        <div style="padding: 10px 14px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 14px;">
          <?= e($reviewMsg) ?>
        </div>
      <?php endif; ?>

      <form action="chi-tiet-san-pham.php?id=<?= (int)$product['id'] ?>" method="post" style="margin-bottom: 22px;">
        <input type="hidden" name="action" value="add_review">
        <div class="form-grid">
          <div class="form-group">
            <label for="rv-name">Họ và tên</label>
            <input type="text" id="rv-name" name="user_name" class="form-control" required value="<?= e($_SESSION['user']['name'] ?? '') ?>" placeholder="Nhập họ tên của bạn">
          </div>
          <div class="form-group">
            <label for="rv-star">Đánh giá sao</label>
            <select id="rv-star" name="rating" class="form-control">
              <option value="5">★★★★★ (5 sao)</option>
              <option value="4">★★★★☆ (4 sao)</option>
              <option value="3">★★★☆☆ (3 sao)</option>
              <option value="2">★★☆☆☆ (2 sao)</option>
              <option value="1">★☆☆☆☆ (1 sao)</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="rv-content">Nội dung đánh giá</label>
          <textarea id="rv-content" name="content" rows="3" class="form-control" required placeholder="Chia sẻ cảm nhận về sản phẩm..."></textarea>
        </div>
        <button type="submit" class="btn btn-red">Gửi đánh giá</button>
      </form>

      <?php foreach ($reviews as $rv): ?>
        <div style="padding: 14px 0; border-top: 1px solid var(--border-light);">
          <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <strong><?= e($rv['user_name']) ?></strong>
            <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 11.5px; font-weight: 700; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 999px;">
              <i class="ri-checkbox-circle-fill"></i> Đã mua hàng
            </span>
            <span style="color: #f59e0b; letter-spacing: 1px;"><?= str_repeat('★', (int)$rv['rating']) ?><?= str_repeat('☆', max(0, 5 - (int)$rv['rating'])) ?></span>
          </div>
          <p style="margin: 8px 0 6px; color: #334155; line-height: 1.6;"><?= nl2br(e($rv['content'])) ?></p>
          <small style="color: var(--text-muted);"><?= e(date('d/m/Y H:i', strtotime($rv['created_at']))) ?></small>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- Sản phẩm tương tự -->
    <?php if (!empty($related)): ?>
      <section>
        <div class="section-heading">
          <h2>Sản phẩm <span>tương tự</span></h2>
        </div>
        <div class="product-grid">
          <?php foreach ($related as $rp): ?>
            <article class="product-card">
              <a href="chi-tiet-san-pham.php?id=<?= (int)$rp['id'] ?>">
                <div class="product-thumb">
                  <img src="<?= e($rp['image']) ?>" alt="<?= e($rp['name']) ?>" loading="lazy">
                </div>
                <h3 class="product-name"><?= e($rp['name']) ?></h3>
                <div class="product-price"><?= vnd($rp['price']) ?></div>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

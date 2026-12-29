<?php
require_once dirname(__DIR__) . '/config/connect.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['admin'], $_SESSION['user'], $_SESSION['role'], $_SESSION['cart'], $_SESSION['cart_owner']);
    header('Location: dang-nhap.php');
    exit;
}

// Phân quyền: chưa đăng nhập -> chuyển sang trang đăng nhập chung dang-nhap.php
if (empty($_SESSION['role'])) {
    header('Location: dang-nhap.php');
    exit;
}

$isAdmin = ($_SESSION['role'] === 'admin' && !empty($_SESSION['admin']));
if (!$isAdmin) {
    http_response_code(403);
    $pageTitle = '403 - Không có quyền truy cập';
    require BASE_PATH . '/src/Views/partials/header.php';
    echo '<main class="page-main"><div class="container"><div class="card-box" style="max-width:540px;margin:28px auto;text-align:center;">';
    echo '<h1 style="color:var(--accent-red);margin-bottom:10px;">403 — Không có quyền truy cập</h1>';
    echo '<p style="color:var(--text-muted);margin-bottom:20px;">Tài khoản hiện tại của bạn đang có vai trò <strong>Khách hàng</strong>, không được phép truy cập trang Quản trị (Admin).</p>';
    echo '<a href="index.php" class="btn btn-navy">Quay về trang chủ</a> ';
    echo '<a href="tai-khoan.php?logout=1" class="btn btn-outline">Đăng xuất</a>';
    echo '</div></div></main>';
    require BASE_PATH . '/src/Views/partials/footer.php';
    exit;
}

// Tự tạo & đồng bộ số điện thoại tài khoản admin (0925931331) và quantri (0925931332)
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("admin", :pw, "admin@shopcaulong.vn", "0925931331")')
    ->execute([':pw' => password_hash('admin123', PASSWORD_BCRYPT)]);
$pdo->prepare('INSERT IGNORE INTO admin (username, password, email, phone) VALUES ("quantri", :pw, "quantri@shopcaulong.vn", "0925931332")')
    ->execute([':pw' => password_hash('Quantri@2026', PASSWORD_BCRYPT)]);
$pdo->exec('UPDATE admin SET phone = "0925931331" WHERE username = "admin" AND phone <> "0925931331"');
$pdo->exec('UPDATE admin SET phone = "0925931332" WHERE username = "quantri" AND phone <> "0925931332"');

// Tự tạo bảng lưu nhiều ảnh cho sản phẩm (Multi-image gallery) nếu chưa có
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_path VARCHAR(500) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

// Tự tạo bảng Tin tức nếu chưa có
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        image VARCHAR(500) NOT NULL,
        category VARCHAR(100) NOT NULL DEFAULT "Đánh giá sản phẩm",
        summary TEXT NOT NULL,
        content LONGTEXT NOT NULL,
        views INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$msg = '';
$err = '';

/**
 * Xử lý upload nhiều ảnh sản phẩm (<= 5MB/ảnh, chỉ cho phép định dạng ảnh hợp lệ)
 */
function handle_multi_image_upload(array $files): array
{
    $uploaded = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $uploaded;
    }

    $uploadDir = __DIR__ . '/assets/uploads/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];
    $count   = count($files['name']);

    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        if (($files['size'][$i] ?? 0) > 5 * 1024 * 1024) {
            continue;
        }
        $ext = strtolower(pathinfo((string)$files['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            continue;
        }
        $fileName = 'prd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target   = $uploadDir . '/' . $fileName;
        if (move_uploaded_file((string)$files['tmp_name'][$i], $target)) {
            $uploaded[] = 'assets/uploads/products/' . $fileName;
        }
    }
    return $uploaded;
}

/**
 * Upload ảnh đại diện bài viết Tin tức (<= 5MB)
 */
function handle_news_image_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }
    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], true)) {
        return null;
    }
    $uploadDir = __DIR__ . '/assets/uploads/news';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $fileName = 'news_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file((string)$file['tmp_name'], $uploadDir . '/' . $fileName)) {
        return 'assets/uploads/news/' . $fileName;
    }
    return null;
}

// Các thao tác CRUD khi đã đăng nhập Admin
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_product') {
        $pid = (int)($_POST['id'] ?? 0);
        $uploadedImages = handle_multi_image_upload($_FILES['product_images'] ?? []);

        $imageUrl = trim((string)($_POST['image'] ?? ''));
        if ($imageUrl === '' && !empty($uploadedImages)) {
            $imageUrl = $uploadedImages[0];
        } elseif ($imageUrl === '') {
            $imageUrl = 'assets/images/default.jpg';
        }

        $price    = (float)($_POST['price'] ?? 0);
        $oldPrice = (float)($_POST['old_price'] ?? 0);
        if ($oldPrice <= 0) {
            $oldPrice = $price;
        }

        $data = [
            ':name'      => trim((string)($_POST['name'] ?? '')),
            ':image'     => $imageUrl,
            ':price'     => $price,
            ':old_price' => $oldPrice,
            ':sku'       => trim((string)($_POST['sku'] ?? '')),
            ':brand'     => trim((string)($_POST['brand'] ?? 'Yonex')),
            ':cat'       => trim((string)($_POST['category'] ?? 'Vợt cầu lông')),
            ':warranty'  => trim((string)($_POST['warranty'] ?? '12 tháng')),
            ':stock'     => (int)($_POST['stock'] ?? 0),
            ':desc'      => sanitize_html((string)($_POST['description'] ?? '')),
            ':specs'     => trim((string)($_POST['specs'] ?? '')),
            ':promo'     => trim((string)($_POST['promotion'] ?? 'Không có ưu đãi')),
        ];

        try {
            if ($pid > 0) {
                $data[':id'] = $pid;
                $pdo->prepare(
                    'UPDATE products
                     SET name=:name, image=:image, price=:price, old_price=:old_price, sku=:sku,
                         brand=:brand, category=:cat, warranty=:warranty, stock=:stock,
                         description=:desc, specs=:specs, promotion=:promo
                     WHERE id=:id'
                )->execute($data);
                $targetId = $pid;
                $msg = 'Đã cập nhật sản phẩm #' . $pid;
            } else {
                $pdo->prepare(
                    'INSERT INTO products (name, image, price, old_price, sku, brand, category, warranty, stock, description, specs, promotion)
                     VALUES (:name, :image, :price, :old_price, :sku, :brand, :cat, :warranty, :stock, :desc, :specs, :promo)'
                )->execute($data);
                $targetId = (int)$pdo->lastInsertId();
                $msg = 'Đã thêm sản phẩm mới #' . $targetId . ' vào MySQL!';
            }

            if (!empty($uploadedImages)) {
                $imgIns = $pdo->prepare('INSERT INTO product_images (product_id, image_path) VALUES (:pid, :path)');
                foreach ($uploadedImages as $imgPath) {
                    $imgIns->execute([':pid' => $targetId, ':path' => $imgPath]);
                }
                $msg .= ' (Đã tải lên ' . count($uploadedImages) . ' ảnh mới)';
            }
            // Xóa Redis Cache sản phẩm để giao diện cập nhật ngay
            RedisCache::instance()->flushPrefix('scl:');
        } catch (PDOException $e) {
            $err = 'Lỗi lưu sản phẩm (kiểm tra trùng mã SKU): ' . $e->getMessage();
        }
    } elseif ($action === 'delete_product') {
        $pid = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $pid]);
        RedisCache::instance()->flushPrefix('scl:');
        $msg = 'Đã xóa sản phẩm #' . $pid;
    } elseif ($action === 'flush_redis') {
        $cleared = RedisCache::instance()->flushPrefix('scl:');
        $msg = "Đã xóa {$cleared} khóa cache trong Redis!";
    } elseif ($action === 'delete_gallery_image') {
        $imgId  = (int)($_POST['image_id'] ?? 0);
        $editId = (int)($_POST['product_id'] ?? 0);
        $st = $pdo->prepare('SELECT image_path FROM product_images WHERE id = :id LIMIT 1');
        $st->execute([':id' => $imgId]);
        $row = $st->fetch();
        if ($row) {
            $fullPath = __DIR__ . '/' . ltrim($row['image_path'], '/');
            if (is_file($fullPath) && str_contains($row['image_path'], 'assets/uploads/')) {
                @unlink($fullPath);
            }
            $pdo->prepare('DELETE FROM product_images WHERE id = :id')->execute([':id' => $imgId]);
        }
        header('Location: admin.php?edit=' . $editId);
        exit;
    } elseif ($action === 'update_order') {
        $oid = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE orders SET status = :s, payment_status = :ps WHERE id = :id')->execute([
            ':s'  => $_POST['status'],
            ':ps' => $_POST['payment_status'],
            ':id' => $oid,
        ]);
        $msg = 'Đã cập nhật trạng thái đơn hàng #' . $oid;
    } elseif ($action === 'create_admin') {
        $aUser  = trim((string)($_POST['new_admin_username'] ?? ''));
        $aEmail = trim((string)($_POST['new_admin_email'] ?? ''));
        $aPhone = trim((string)($_POST['new_admin_phone'] ?? ''));
        $aPass  = (string)($_POST['new_admin_password'] ?? '');

        if (mb_strlen($aUser) < 3 || $aEmail === '' || $aPhone === '' || mb_strlen($aPass) < 6) {
            $err = 'Vui lòng nhập đầy đủ thông tin tài khoản Admin (mật khẩu tối thiểu 6 ký tự).';
        } else {
            try {
                $pdo->prepare('INSERT INTO admin (username, password, email, phone) VALUES (:u, :pw, :e, :p)')
                    ->execute([
                        ':u'  => $aUser,
                        ':pw' => password_hash($aPass, PASSWORD_BCRYPT),
                        ':e'  => $aEmail,
                        ':p'  => $aPhone,
                    ]);
                $msg = 'Đã tạo tài khoản Admin mới: ' . $aUser;
            } catch (PDOException $e) {
                $err = 'Tên đăng nhập, email hoặc số điện thoại Admin đã tồn tại.';
            }
        }
    } elseif ($action === 'save_news') {
        $nid       = (int)($_POST['news_id'] ?? 0);
        $nTitle    = trim((string)($_POST['news_title'] ?? ''));
        $nCategory = trim((string)($_POST['news_category'] ?? 'Đánh giá sản phẩm'));
        $nSummary  = trim((string)($_POST['news_summary'] ?? ''));
        $nContent  = sanitize_html((string)($_POST['news_content'] ?? ''));
        $nImage    = trim((string)($_POST['news_image'] ?? ''));

        $uploadedNewsImg = handle_news_image_upload($_FILES['news_image_file'] ?? []);
        if ($uploadedNewsImg !== null) {
            $nImage = $uploadedNewsImg;
        } elseif ($nImage === '') {
            $nImage = 'assets/images/news/news-1.jpg';
        }

        if ($nTitle === '' || $nSummary === '') {
            $err = 'Vui lòng nhập đầy đủ Tiêu đề và Mô tả ngắn cho bài viết.';
        } else {
            if ($nid > 0) {
                $pdo->prepare(
                    'UPDATE news SET title = :t, image = :img, category = :cat, summary = :sum, content = :cnt WHERE id = :id'
                )->execute([
                    ':t'   => $nTitle,
                    ':img' => $nImage,
                    ':cat' => $nCategory,
                    ':sum' => $nSummary,
                    ':cnt' => $nContent,
                    ':id'  => $nid,
                ]);
                $msg = 'Đã cập nhật bài viết Tin tức #' . $nid;
            } else {
                $pdo->prepare(
                    'INSERT INTO news (title, image, category, summary, content, views) VALUES (:t, :img, :cat, :sum, :cnt, 0)'
                )->execute([
                    ':t'   => $nTitle,
                    ':img' => $nImage,
                    ':cat' => $nCategory,
                    ':sum' => $nSummary,
                    ':cnt' => $nContent,
                ]);
                $msg = 'Đã thêm bài viết Tin tức mới #' . (int)$pdo->lastInsertId();
            }
        }
    } elseif ($action === 'delete_news') {
        $nid = (int)($_POST['news_id'] ?? 0);
        $st = $pdo->prepare('SELECT image FROM news WHERE id = :id LIMIT 1');
        $st->execute([':id' => $nid]);
        $row = $st->fetch();
        if ($row && str_contains((string)$row['image'], 'assets/uploads/news/')) {
            $fp = __DIR__ . '/' . ltrim((string)$row['image'], '/');
            if (is_file($fp)) {
                @unlink($fp);
            }
        }
        $pdo->prepare('DELETE FROM news WHERE id = :id')->execute([':id' => $nid]);
        $msg = 'Đã xóa bài viết Tin tức #' . $nid;
    }
}

// Nạp sản phẩm đang sửa (nếu có ?edit=<id>)
$editing       = null;
$editingImages = [];
if ($isAdmin && isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $eStmt->execute([':id' => (int)$_GET['edit']]);
    $editing = $eStmt->fetch() ?: null;

    if ($editing) {
        $gStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = :pid ORDER BY id ASC');
        $gStmt->execute([':pid' => (int)$editing['id']]);
        $editingImages = $gStmt->fetchAll();
    }
}

// Nạp bài viết Tin tức đang sửa (nếu có ?edit_news=<id>)
$editingNews = null;
if ($isAdmin && isset($_GET['edit_news']) && (int)$_GET['edit_news'] > 0) {
    $enStmt = $pdo->prepare('SELECT * FROM news WHERE id = :id LIMIT 1');
    $enStmt->execute([':id' => (int)$_GET['edit_news']]);
    $editingNews = $enStmt->fetch() ?: null;
}

$pageTitle = 'Quản trị - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<!-- Quill Rich Text Editor (miễn phí, không cần API key) -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">

<main class="page-main">
  <div class="container">
    <?php
      $totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
      $totalOrders   = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
      $totalUsers    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
      $totalNews     = (int)$pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();
      $newsList      = $pdo->query('SELECT * FROM news ORDER BY id DESC')->fetchAll();
      $isEditNews    = $editingNews !== null;

      // Tìm kiếm & phân trang toàn bộ sản phẩm trong Admin (10 sản phẩm / trang)
      $adminSearch = trim((string)($_GET['q'] ?? ''));
      $pWhere = '1 = 1';
      $pBind  = [];
      if ($adminSearch !== '') {
          $pWhere = '(name LIKE :q1 OR sku LIKE :q2 OR category LIKE :q3 OR brand LIKE :q4)';
          $kw = '%' . $adminSearch . '%';
          $pBind = [':q1' => $kw, ':q2' => $kw, ':q3' => $kw, ':q4' => $kw];
      }

      $pCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE {$pWhere}");
      $pCountStmt->execute($pBind);
      $filteredProducts = (int)$pCountStmt->fetchColumn();

      $perPage    = 10;
      $totalPages = max(1, (int)ceil($filteredProducts / $perPage));
      $page       = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
      $offset     = ($page - 1) * $perPage;

      $pStmt = $pdo->prepare("SELECT * FROM products WHERE {$pWhere} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
      $pStmt->execute($pBind);
      $products = $pStmt->fetchAll();

      $buildAdminPageUrl = function (int $targetPage) use ($adminSearch): string {
          $params = array_filter([
              'q'    => $adminSearch,
              'page' => $targetPage > 1 ? $targetPage : '',
          ], fn($v) => $v !== '');
          return 'admin.php' . (!empty($params) ? '?' . http_build_query($params) : '') . '#admin-products-list';
      };

      $orders = $pdo->query('SELECT * FROM orders ORDER BY order_date DESC LIMIT 20')->fetchAll();
      $isEdit = $editing !== null;
    ?>
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
        <h1 style="font-size: 24px; color: var(--nav-blue);">Bảng quản trị Shop Cầu Lông</h1>
        <a href="admin.php?logout=1" class="btn btn-outline">Đăng xuất Admin</a>
      </div>

      <?php if ($msg !== ''): ?>
        <div class="card-box" style="background: #dcfce7; color: #166534; padding: 12px 18px;"><?= e($msg) ?></div>
      <?php endif; ?>
      <?php if ($err !== ''): ?>
        <div class="card-box" style="background: #fee2e2; color: #991b1b; padding: 12px 18px;"><?= e($err) ?></div>
      <?php endif; ?>

      <div class="kpi-grid">
        <div class="kpi-card">
          <span class="kpi-label">Sản phẩm trong kho</span>
          <strong class="kpi-value"><?= $totalProducts ?></strong>
        </div>
        <div class="kpi-card kpi-accent-red">
          <span class="kpi-label">Tổng đơn hàng</span>
          <strong class="kpi-value"><?= $totalOrders ?></strong>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Khách hàng đăng ký</span>
          <strong class="kpi-value"><?= $totalUsers ?></strong>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Bài viết Tin tức</span>
          <strong class="kpi-value"><?= $totalNews ?></strong>
        </div>
      </div>

      <!-- Trạng thái hạ tầng mở rộng: Redis Cache & RabbitMQ Queue (Docker) -->
      <?php
        $redisObj = RedisCache::instance();
        $redisUp  = $redisObj->isConnected() && $redisObj->ping();
        $mqObj    = new RabbitMQClient();
        $mqUp     = $mqObj->isConnected();
        $mqOrders = $mqUp ? ($mqObj->getQueueMessageCount('shopcaulong_orders') ?? 0) : null;
      ?>
      <section class="card-box" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; padding: 14px 20px; margin-bottom: 24px;">
        <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap; font-size: 13.5px;">
          <div>
            <strong>Redis Cache:</strong>
            <?php if ($redisUp): ?>
              <span style="color: #166534; background: #dcfce7; padding: 2px 9px; border-radius: 999px; font-weight: 700; font-size: 12px;">● Đang hoạt động (6379)</span>
            <?php else: ?>
              <span style="color: #64748b; background: #f1f5f9; padding: 2px 9px; border-radius: 999px; font-weight: 600; font-size: 12px;">○ Chưa bật (Fallback MySQL)</span>
            <?php endif; ?>
          </div>
          <div>
            <strong>RabbitMQ Queue:</strong>
            <?php if ($mqUp): ?>
              <span style="color: #166534; background: #dcfce7; padding: 2px 9px; border-radius: 999px; font-weight: 700; font-size: 12px;">● Đang hoạt động (<?= (int)$mqOrders ?> chờ xử lý)</span>
            <?php else: ?>
              <span style="color: #64748b; background: #f1f5f9; padding: 2px 9px; border-radius: 999px; font-weight: 600; font-size: 12px;">○ Chưa bật</span>
            <?php endif; ?>
          </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
          <?php if ($redisUp): ?>
            <form action="admin.php" method="post" style="margin: 0;">
              <input type="hidden" name="action" value="flush_redis">
              <button type="submit" class="btn btn-outline" style="padding: 6px 12px; font-size: 13px;">Xóa Redis Cache</button>
            </form>
          <?php endif; ?>
          <a href="http://localhost:15672" target="_blank" class="btn btn-navy" style="padding: 6px 12px; font-size: 13px;">Mở RabbitMQ UI</a>
        </div>
      </section>

      <!-- Biểu đồ thống kê Chart.js nạp dữ liệu qua Fetch API (Tuần 5: 3.5 AJAX + 3.6 Thư viện JS) -->
      <section class="form-grid" style="margin-bottom: 24px;">
        <div class="card-box" style="margin-bottom: 0;">
          <h2 style="font-size: 17px; color: var(--nav-blue); margin-bottom: 12px;">📈 Doanh thu 7 ngày gần nhất (VNĐ)</h2>
          <canvas id="revenueChart" height="170"></canvas>
        </div>
        <div class="card-box" style="margin-bottom: 0;">
          <h2 style="font-size: 17px; color: var(--nav-blue); margin-bottom: 12px;">🏸 Sản phẩm theo danh mục</h2>
          <canvas id="categoryChart" height="170"></canvas>
        </div>
      </section>

      <!-- Form Thêm / Sửa sản phẩm (CRUD + Upload nhiều ảnh + Quill Rich Text Editor) -->
      <section class="card-box" id="product-form-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
          <h2 style="font-size: 19px; color: var(--nav-blue);">
            <?= $isEdit ? '✏️ Chỉnh sửa sản phẩm #' . (int)$editing['id'] : '➕ Thêm sản phẩm mới' ?>
          </h2>
          <?php if ($isEdit): ?>
            <a href="admin.php" class="btn btn-outline" style="padding: 6px 12px;">Hủy sửa / Thêm mới</a>
          <?php endif; ?>
        </div>

        <form id="admin-product-form" action="admin.php" method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="save_product">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label>Tên sản phẩm (*)</label>
              <input type="text" name="name" class="form-control" required value="<?= e($editing['name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Mã SKU (*)</label>
              <input type="text" name="sku" class="form-control" required value="<?= e($editing['sku'] ?? '') ?>" placeholder="VD: YNX-NEW01">
            </div>
            <div class="form-group">
              <label>Giá bán (VNĐ) (*)</label>
              <input type="number" name="price" class="form-control" required min="0" step="1000" value="<?= e((string)($editing['price'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>Giá gốc (VNĐ)</label>
              <input type="number" name="old_price" class="form-control" min="0" step="1000" value="<?= e((string)($editing['old_price'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>Thương hiệu</label>
              <input type="text" name="brand" class="form-control" value="<?= e($editing['brand'] ?? 'Yonex') ?>">
            </div>
            <div class="form-group">
              <label>Danh mục</label>
              <select name="category" class="form-control">
                <?php
                $cats = ['Vợt cầu lông', 'Giày cầu lông', 'Áo cầu lông', 'Quần cầu lông', 'Váy cầu lông', 'Túi cầu lông', 'Phụ kiện cầu lông', 'Ống cầu lông'];
                $curCat = $editing['category'] ?? 'Vợt cầu lông';
                foreach ($cats as $c):
                ?>
                  <option value="<?= e($c) ?>" <?= $curCat === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Tồn kho</label>
              <input type="number" name="stock" class="form-control" min="0" value="<?= e((string)($editing['stock'] ?? 50)) ?>">
            </div>
            <div class="form-group">
              <label>Bảo hành</label>
              <input type="text" name="warranty" class="form-control" value="<?= e($editing['warranty'] ?? '12 tháng') ?>">
            </div>
            <div class="form-group">
              <label>Link ảnh đại diện (URL hoặc bỏ trống nếu upload file)</label>
              <input type="text" name="image" class="form-control" value="<?= e($editing['image'] ?? '') ?>" placeholder="https://... hoặc assets/uploads/...">
            </div>
            <div class="form-group">
              <label>Upload nhiều ảnh sản phẩm (giữ Ctrl chọn nhiều ảnh, ≤ 5MB/ảnh)</label>
              <input type="file" name="product_images[]" class="form-control" multiple accept="image/*">
            </div>
            <div class="form-group">
              <label>Thông số kỹ thuật</label>
              <input type="text" name="specs" class="form-control" value="<?= e($editing['specs'] ?? '') ?>" placeholder="Trọng lượng: 4U | Điểm cân bằng: 295mm...">
            </div>
            <div class="form-group">
              <label>Khuyến mãi</label>
              <input type="text" name="promotion" class="form-control" value="<?= e($editing['promotion'] ?? 'Không có ưu đãi') ?>">
            </div>
          </div>

          <!-- Rich Text Editor (Quill.js) cho Mô tả sản phẩm -->
          <div class="form-group" style="margin-top: 8px;">
            <label>Mô tả chi tiết sản phẩm (Rich Text Editor)</label>
            <div id="quill-editor" style="height: 180px; background: #fff;"><?= sanitize_html($editing['description'] ?? '<p>Sản phẩm chính hãng chất lượng cao.</p>') ?></div>
            <input type="hidden" name="description" id="description-hidden">
          </div>

          <button type="submit" class="btn btn-red">
            <?= $isEdit ? '💾 Lưu cập nhật sản phẩm' : '+ Thêm sản phẩm mới' ?>
          </button>
        </form>

        <!-- Quản lý thư viện nhiều ảnh đã tải lên khi đang sửa -->
        <?php if ($isEdit && !empty($editingImages)): ?>
          <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
            <h3 style="font-size: 15px; color: var(--nav-blue); margin-bottom: 10px;">Thư viện ảnh phụ đã tải lên (<?= count($editingImages) ?> ảnh)</h3>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
              <?php foreach ($editingImages as $gi): ?>
                <div style="border: 1px solid var(--border-light); border-radius: 8px; padding: 8px; text-align: center; background: #fff;">
                  <img src="<?= e($gi['image_path']) ?>" alt="" style="width: 84px; height: 84px; object-fit: contain; margin-bottom: 6px;">
                  <form action="admin.php" method="post" onsubmit="return confirm('Xóa ảnh này?');">
                    <input type="hidden" name="action" value="delete_gallery_image">
                    <input type="hidden" name="image_id" value="<?= (int)$gi['id'] ?>">
                    <input type="hidden" name="product_id" value="<?= (int)$editing['id'] ?>">
                    <button type="submit" class="btn btn-outline" style="padding: 3px 8px; font-size: 12px; color: var(--accent-red);">Xóa ảnh</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </section>

      <!-- Quản lý đơn hàng -->
      <section class="card-box">
        <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">Đơn hàng gần đây</h2>
        <?php if (empty($orders)): ?>
          <p style="color: var(--text-muted);">Chưa có đơn hàng nào.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="styled-table">
              <thead><tr><th>Mã</th><th>Khách hàng &amp; Ghi chú</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
              <tbody>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td>
                      <?= e($o['full_name']) ?> (<?= e($o['phone']) ?>)
                      <?php if (!empty($o['note'])): ?>
                        <div style="font-size: 12px; color: #a50064; margin-top: 3px;"><?= e($o['note']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td style="font-weight: 700; color: var(--accent-red);"><?= vnd($o['final_total']) ?></td>
                    <td>
                      <form action="admin.php" method="post" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <input type="hidden" name="action" value="update_order">
                        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <select name="status" class="form-control" style="width: auto; padding: 4px 8px;">
                          <?php foreach (['Chờ xử lý', 'Đang xử lý', 'Đã giao', 'Hủy'] as $st): ?>
                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                          <?php endforeach; ?>
                        </select>
                        <select name="payment_status" class="form-control" style="width: auto; padding: 4px 8px;">
                          <?php foreach (['Chưa thanh toán', 'Đã thanh toán', 'Hoàn tiền'] as $ps): ?>
                            <option value="<?= $ps ?>" <?= $o['payment_status'] === $ps ? 'selected' : '' ?>><?= $ps ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-navy" style="padding: 4px 12px;">Lưu</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <!-- Quản lý tài khoản Admin -->
      <?php $admins = $pdo->query('SELECT id, username, email, phone FROM admin ORDER BY id ASC')->fetchAll(); ?>
      <section class="card-box">
        <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">Quản lý tài khoản Quản trị viên (<?= count($admins) ?>)</h2>
        <form action="admin.php" method="post" class="form-grid" style="margin-bottom: 18px;">
          <input type="hidden" name="action" value="create_admin">
          <div class="form-group"><label>Tên đăng nhập Admin (*)</label><input type="text" name="new_admin_username" class="form-control" required placeholder="VD: admin_nhom2"></div>
          <div class="form-group"><label>Mật khẩu (*)</label><input type="password" name="new_admin_password" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự"></div>
          <div class="form-group"><label>Email (*)</label><input type="email" name="new_admin_email" class="form-control" required placeholder="admin2@shopcaulong.vn"></div>
          <div class="form-group"><label>Số điện thoại (*)</label><input type="tel" name="new_admin_phone" class="form-control" required placeholder="0909123456"></div>
          <div><button type="submit" class="btn btn-navy">+ Tạo tài khoản Admin mới</button></div>
        </form>
        <div class="table-responsive">
          <table class="styled-table">
            <thead><tr><th>ID</th><th>Tên đăng nhập</th><th>Email</th><th>Số điện thoại</th></tr></thead>
            <tbody>
              <?php foreach ($admins as $ad): ?>
                <tr>
                  <td>#<?= (int)$ad['id'] ?></td>
                  <td><strong><?= e($ad['username']) ?></strong></td>
                  <td><?= e($ad['email']) ?></td>
                  <td><?= e($ad['phone']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Quản lý Tin tức & Bài viết (Đầy đủ CRUD + Upload ảnh + Quill Rich Text Editor) -->
      <section class="card-box" id="admin-news-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
          <h2 style="font-size: 19px; color: var(--nav-blue);">
            <?= $isEditNews ? '✏️ Chỉnh sửa bài viết Tin tức #' . (int)$editingNews['id'] : '📰 Quản lý Tin tức &amp; Bài viết (' . count($newsList) . ')' ?>
          </h2>
          <div style="display: flex; gap: 8px;">
            <a href="tin-tuc.php" target="_blank" class="btn btn-outline" style="padding: 6px 12px;">Xem trang Tin tức</a>
            <?php if ($isEditNews): ?>
              <a href="admin.php#admin-news-section" class="btn btn-outline" style="padding: 6px 12px;">Hủy sửa / Thêm mới</a>
            <?php endif; ?>
          </div>
        </div>

        <form id="admin-news-form" action="admin.php#admin-news-section" method="post" enctype="multipart/form-data" style="margin-bottom: 22px; padding-bottom: 18px; border-bottom: 1px solid var(--border-light);">
          <input type="hidden" name="action" value="save_news">
          <input type="hidden" name="news_id" value="<?= (int)($editingNews['id'] ?? 0) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label>Tiêu đề bài viết (*)</label>
              <input type="text" name="news_title" class="form-control" required value="<?= e($editingNews['title'] ?? '') ?>" placeholder="VD: Đánh giá vợt Yonex Nanoflare 1000Z...">
            </div>
            <div class="form-group">
              <label>Chuyên mục (*)</label>
              <select name="news_category" class="form-control">
                <?php
                $newsCats = ['Đánh giá sản phẩm', 'Sân cầu lông', 'Tin tức & Giải đấu', 'Kiến thức cầu lông', 'Kỹ thuật & Tập luyện', 'Hướng dẫn mua hàng'];
                $curNewsCat = $editingNews['category'] ?? 'Đánh giá sản phẩm';
                foreach ($newsCats as $nc):
                ?>
                  <option value="<?= e($nc) ?>" <?= $curNewsCat === $nc ? 'selected' : '' ?>><?= e($nc) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Link ảnh đại diện (URL hoặc giữ nguyên nếu upload file)</label>
              <input type="text" name="news_image" class="form-control" value="<?= e($editingNews['image'] ?? '') ?>" placeholder="assets/images/news/... hoặc https://...">
            </div>
            <div class="form-group">
              <label>Hoặc Upload ảnh đại diện mới (≤ 5MB)</label>
              <input type="file" name="news_image_file" class="form-control" accept="image/*">
            </div>
          </div>

          <div class="form-group">
            <label>Mô tả ngắn / Tóm tắt (*)</label>
            <textarea name="news_summary" rows="2" class="form-control" required placeholder="Đoạn giới thiệu ngắn hiển thị ngoài danh sách tin tức..."><?= e($editingNews['summary'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label>Nội dung chi tiết bài viết (Rich Text Editor)</label>
            <div id="news-quill-editor" style="height: 200px; background: #fff;"><?= sanitize_html($editingNews['content'] ?? '<p>Nhập nội dung bài viết cầu lông tại đây...</p>') ?></div>
            <input type="hidden" name="news_content" id="news-content-hidden">
          </div>

          <button type="submit" class="btn btn-red">
            <?= $isEditNews ? '💾 Lưu cập nhật bài viết' : '+ Đăng bài viết mới' ?>
          </button>
        </form>

        <div class="table-responsive">
          <table class="styled-table">
            <thead>
              <tr><th>ID</th><th>Ảnh</th><th>Tiêu đề bài viết</th><th>Chuyên mục</th><th>Lượt xem</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
              <?php if (empty($newsList)): ?>
                <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 20px;">Chưa có bài viết nào.</td></tr>
              <?php else: ?>
                <?php foreach ($newsList as $nw): ?>
                  <tr>
                    <td>#<?= (int)$nw['id'] ?></td>
                    <td><img src="<?= e($nw['image']) ?>" alt="" style="width: 64px; height: 42px; object-fit: cover; border-radius: 6px;"></td>
                    <td>
                      <a href="tin-tuc.php?id=<?= (int)$nw['id'] ?>" target="_blank" style="font-weight: 600; color: var(--nav-blue);"><?= e($nw['title']) ?></a>
                      <div style="font-size: 12px; color: var(--text-muted);"><?= e(date('d/m/Y H:i', strtotime($nw['created_at']))) ?></div>
                    </td>
                    <td><?= e($nw['category']) ?></td>
                    <td><?= (int)$nw['views'] ?></td>
                    <td>
                      <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <a href="admin.php?edit_news=<?= (int)$nw['id'] ?>#admin-news-section" class="btn btn-navy" style="padding: 4px 10px;">Sửa</a>
                        <form action="admin.php#admin-news-section" method="post" onsubmit="return confirm('Xóa bài viết Tin tức này?');">
                          <input type="hidden" name="action" value="delete_news">
                          <input type="hidden" name="news_id" value="<?= (int)$nw['id'] ?>">
                          <button type="submit" class="btn btn-outline" style="padding: 4px 10px; color: var(--accent-red);">Xóa</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Danh sách toàn bộ sản phẩm có tìm kiếm + phân trang (đủ nút Sửa + Xóa) -->
      <section class="card-box" id="admin-products-list">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
          <h2 style="font-size: 18px; color: var(--nav-blue);">
            Tất cả sản phẩm (Hiển thị <?= count($products) ?> / <?= $filteredProducts ?> — Trang <?= $page ?>/<?= $totalPages ?>)
          </h2>
          <form action="admin.php#admin-products-list" method="get" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="text" name="q" value="<?= e($adminSearch) ?>" class="form-control" style="width: 240px; padding: 7px 12px;" placeholder="Tìm tên, SKU, hãng...">
            <button type="submit" class="btn btn-navy" style="padding: 7px 14px;">Tìm</button>
            <?php if ($adminSearch !== ''): ?>
              <a href="admin.php#admin-products-list" class="btn btn-outline" style="padding: 7px 12px;">Xóa lọc</a>
            <?php endif; ?>
          </form>
        </div>

        <div class="table-responsive">
          <table class="styled-table">
            <thead><tr><th>ID</th><th>Ảnh</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Kho</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 24px;">Không tìm thấy sản phẩm nào.</td></tr>
              <?php else: ?>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td><img src="<?= e($p['image']) ?>" alt="" style="width: 44px; height: 44px; object-fit: contain;"></td>
                    <td><?= e($p['name']) ?><br><small style="color: var(--text-muted);"><?= e($p['sku']) ?></small></td>
                    <td><?= e($p['category']) ?></td>
                    <td style="font-weight: 700; color: var(--accent-red);"><?= vnd($p['price']) ?></td>
                    <td><?= (int)$p['stock'] ?></td>
                    <td>
                      <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <a href="admin.php?edit=<?= (int)$p['id'] ?>#product-form-section" class="btn btn-navy" style="padding: 4px 10px;">Sửa</a>
                        <form action="admin.php" method="post" onsubmit="return confirm('Xóa sản phẩm này?');">
                          <input type="hidden" name="action" value="delete_product">
                          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                          <button type="submit" class="btn btn-outline" style="padding: 4px 10px; color: var(--accent-red);">Xóa</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Phân trang sản phẩm Admin">
            <?php if ($page > 1): ?>
              <a href="<?= e($buildAdminPageUrl($page - 1)) ?>" class="page-link">&laquo; Trước</a>
            <?php else: ?>
              <span class="page-link disabled">&laquo; Trước</span>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);
            if ($start > 1):
            ?>
              <a href="<?= e($buildAdminPageUrl(1)) ?>" class="page-link">1</a>
              <?php if ($start > 2): ?><span class="page-dots">...</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
              <a href="<?= e($buildAdminPageUrl($i)) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
              <?php if ($end < $totalPages - 1): ?><span class="page-dots">...</span><?php endif; ?>
              <a href="<?= e($buildAdminPageUrl($totalPages)) ?>" class="page-link"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
              <a href="<?= e($buildAdminPageUrl($page + 1)) ?>" class="page-link">Sau &raquo;</a>
            <?php else: ?>
              <span class="page-link disabled">Sau &raquo;</span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      </section>

      <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
      <script>
        // Nạp dữ liệu biểu đồ Chart.js bằng Fetch API (Tuần 5)
        fetch('api.php?action=admin_stats')
          .then(res => res.json())
          .then(data => {
            if (!data.ok) return;
            const revCtx = document.getElementById('revenueChart');
            if (revCtx) {
              new Chart(revCtx, {
                type: 'bar',
                data: {
                  labels: data.revenue.labels,
                  datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: data.revenue.values,
                    backgroundColor: 'rgba(230, 57, 70, 0.8)',
                    borderColor: '#e63946',
                    borderWidth: 1,
                    borderRadius: 6
                  }]
                },
                options: { responsive: true, scales: { y: { beginAtZero: true } } }
              });
            }
            const catCtx = document.getElementById('categoryChart');
            if (catCtx) {
              new Chart(catCtx, {
                type: 'doughnut',
                data: {
                  labels: data.categories.labels,
                  datasets: [{
                    data: data.categories.values,
                    backgroundColor: ['#1d3557', '#e63946', '#f97316', '#22c55e', '#3b82f6', '#8b5cf6', '#eab308', '#14b8a6']
                  }]
                },
                options: { responsive: true, plugins: { legend: { position: 'right' } } }
              });
            }
          })
          .catch(err => console.error('Chart stats error:', err));
      </script>
      <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
      <script>
        const quill = new Quill('#quill-editor', {
          theme: 'snow',
          placeholder: 'Nhập mô tả chi tiết sản phẩm...',
          modules: {
            toolbar: [
              [{ header: [2, 3, false] }],
              ['bold', 'italic', 'underline', 'strike'],
              [{ color: [] }, { background: [] }],
              [{ list: 'ordered' }, { list: 'bullet' }],
              [{ align: [] }],
              ['clean']
            ]
          }
        });
        const form = document.getElementById('admin-product-form');
        const hiddenDesc = document.getElementById('description-hidden');
        if (form && hiddenDesc) {
          form.addEventListener('submit', () => {
            hiddenDesc.value = quill.root.innerHTML;
          });
        }

        const newsEditorEl = document.getElementById('news-quill-editor');
        if (newsEditorEl) {
          const newsQuill = new Quill('#news-quill-editor', {
            theme: 'snow',
            placeholder: 'Nhập nội dung chi tiết bài viết...',
            modules: {
              toolbar: [
                [{ header: [2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ color: [] }, { background: [] }],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ align: [] }],
                ['link', 'clean']
              ]
            }
          });
          const newsForm = document.getElementById('admin-news-form');
          const hiddenNews = document.getElementById('news-content-hidden');
          if (newsForm && hiddenNews) {
            newsForm.addEventListener('submit', () => {
              hiddenNews.value = newsQuill.root.innerHTML;
            });
          }
        }
      </script>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

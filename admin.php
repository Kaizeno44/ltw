<?php
require_once __DIR__ . '/connect.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['admin']);
    header('Location: admin.php');
    exit;
}

// Tự tạo tài khoản admin mặc định (admin / admin123) nếu bảng admin đang trống
if ((int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO admin (username, password, email, phone) VALUES ("admin", :pw, "admin@shopcaulong.vn", "0984241345")')
        ->execute([':pw' => password_hash('admin123', PASSWORD_BCRYPT)]);
}

$msg = '';
$err = '';

// Đăng nhập Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'admin_login') {
    $u = trim((string)($_POST['username'] ?? ''));
    $p = (string)($_POST['password'] ?? '');
    $st = $pdo->prepare('SELECT * FROM admin WHERE username = :u LIMIT 1');
    $st->execute([':u' => $u]);
    $adm = $st->fetch();
    if ($adm && password_verify($p, $adm['password'])) {
        $_SESSION['admin'] = $adm;
    } else {
        $err = 'Sai tên đăng nhập hoặc mật khẩu quản trị.';
    }
}

$isAdmin = !empty($_SESSION['admin']);

// Các thao tác CRUD khi đã đăng nhập Admin
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_product') {
        $pid = (int)($_POST['id'] ?? 0);
        $data = [
            ':name'  => trim((string)$_POST['name']),
            ':image' => trim((string)$_POST['image']),
            ':price' => (float)$_POST['price'],
            ':sku'   => trim((string)$_POST['sku']),
            ':brand' => trim((string)$_POST['brand']),
            ':cat'   => trim((string)$_POST['category']),
            ':stock' => (int)$_POST['stock'],
            ':desc'  => trim((string)$_POST['description']),
        ];
        try {
            if ($pid > 0) {
                $data[':id'] = $pid;
                $pdo->prepare(
                    'UPDATE products SET name=:name, image=:image, price=:price, old_price=:price, sku=:sku, brand=:brand, category=:cat, stock=:stock, description=:desc WHERE id=:id'
                )->execute($data);
                $msg = 'Đã cập nhật sản phẩm #' . $pid;
            } else {
                $pdo->prepare(
                    'INSERT INTO products (name, image, price, old_price, sku, brand, category, warranty, stock, description, specs, promotion)
                     VALUES (:name, :image, :price, :price, :sku, :brand, :cat, "12 tháng", :stock, :desc, "Đang cập nhật", "Không có ưu đãi")'
                )->execute($data);
                $msg = 'Đã thêm sản phẩm mới vào MySQL!';
            }
        } catch (PDOException $e) {
            $err = 'Lỗi lưu sản phẩm: ' . $e->getMessage();
        }
    } elseif ($action === 'delete_product') {
        $pid = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $pid]);
        $msg = 'Đã xóa sản phẩm #' . $pid;
    } elseif ($action === 'update_order') {
        $oid = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE orders SET status = :s, payment_status = :ps WHERE id = :id')->execute([
            ':s'  => $_POST['status'],
            ':ps' => $_POST['payment_status'],
            ':id' => $oid,
        ]);
        $msg = 'Đã cập nhật trạng thái đơn hàng #' . $oid;
    }
}

$pageTitle = 'Quản trị - Shop Cầu Lông';
require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <div class="container">
    <?php if (!$isAdmin): ?>
      <div class="card-box" style="max-width: 440px; margin: 20px auto;">
        <h1 style="font-size: 22px; color: var(--nav-blue); margin-bottom: 6px;">Đăng nhập Quản trị (Admin)</h1>
        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 16px;">Tài khoản mặc định: <code>admin</code> / <code>admin123</code></p>
        <?php if ($err !== ''): ?>
          <div style="padding: 10px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 12px;"><?= e($err) ?></div>
        <?php endif; ?>
        <form action="admin.php" method="post">
          <input type="hidden" name="action" value="admin_login">
          <div class="form-group">
            <label>Tên đăng nhập</label>
            <input type="text" name="username" class="form-control" required placeholder="admin">
          </div>
          <div class="form-group">
            <label>Mật khẩu</label>
            <input type="password" name="password" class="form-control" required placeholder="••••••">
          </div>
          <button type="submit" class="btn btn-red" style="width: 100%;">Đăng nhập quản trị</button>
        </form>
      </div>
    <?php else:
      $totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
      $totalOrders   = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
      $totalUsers    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
      $products      = $pdo->query('SELECT * FROM products ORDER BY id DESC LIMIT 30')->fetchAll();
      $orders        = $pdo->query('SELECT * FROM orders ORDER BY order_date DESC LIMIT 20')->fetchAll();
    ?>
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 style="font-size: 24px; color: var(--nav-blue);">Bảng quản trị Shop Cầu Lông</h1>
        <a href="admin.php?logout=1" class="btn btn-outline">Đăng xuất Admin</a>
      </div>

      <?php if ($msg !== ''): ?>
        <div class="card-box" style="background: #dcfce7; color: #166534; padding: 12px 18px;"><?= e($msg) ?></div>
      <?php endif; ?>
      <?php if ($err !== ''): ?>
        <div class="card-box" style="background: #fee2e2; color: #991b1b; padding: 12px 18px;"><?= e($err) ?></div>
      <?php endif; ?>

      <div class="policy-grid" style="max-width: 100%; margin-bottom: 24px;">
        <div class="policy-card"><strong style="font-size: 24px; color: var(--nav-blue);"><?= $totalProducts ?></strong><p>Sản phẩm trong MySQL</p></div>
        <div class="policy-card"><strong style="font-size: 24px; color: var(--accent-red);"><?= $totalOrders ?></strong><p>Tổng đơn hàng</p></div>
        <div class="policy-card"><strong style="font-size: 24px; color: var(--accent-green-dark);"><?= $totalUsers ?></strong><p>Khách hàng</p></div>
        <div class="policy-card"><strong style="font-size: 24px; color: var(--accent-orange);">MySQL</strong><p>Đã kết nối webcaulong</p></div>
      </div>

      <!-- Thêm sản phẩm mới -->
      <section class="card-box">
        <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">Thêm sản phẩm mới</h2>
        <form action="admin.php" method="post" class="form-grid">
          <input type="hidden" name="action" value="save_product">
          <div class="form-group"><label>Tên sản phẩm *</label><input type="text" name="name" class="form-control" required></div>
          <div class="form-group"><label>Mã SKU *</label><input type="text" name="sku" class="form-control" required placeholder="VD: YNX-NEW01"></div>
          <div class="form-group"><label>URL Hình ảnh *</label><input type="text" name="image" class="form-control" required placeholder="https://..."></div>
          <div class="form-group"><label>Giá bán (VNĐ) *</label><input type="number" name="price" class="form-control" required min="0" step="1000"></div>
          <div class="form-group"><label>Thương hiệu</label><input type="text" name="brand" class="form-control" value="Yonex"></div>
          <div class="form-group"><label>Danh mục</label><input type="text" name="category" class="form-control" value="Vợt cầu lông"></div>
          <div class="form-group"><label>Tồn kho</label><input type="number" name="stock" class="form-control" value="50"></div>
          <div class="form-group"><label>Mô tả</label><input type="text" name="description" class="form-control" value="Sản phẩm chính hãng chất lượng cao."></div>
          <div><button type="submit" class="btn btn-red">+ Thêm sản phẩm</button></div>
        </form>
      </section>

      <!-- Quản lý đơn hàng -->
      <section class="card-box">
        <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">Đơn hàng gần đây</h2>
        <?php if (empty($orders)): ?>
          <p style="color: var(--text-muted);">Chưa có đơn hàng nào.</p>
        <?php else: ?>
          <table class="styled-table">
            <thead><tr><th>Mã</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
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
        <?php endif; ?>
      </section>

      <!-- Danh sách sản phẩm mới nhất -->
      <section class="card-box">
        <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">30 sản phẩm mới nhất trong MySQL</h2>
        <table class="styled-table">
          <thead><tr><th>ID</th><th>Ảnh</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Kho</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>#<?= (int)$p['id'] ?></td>
                <td><img src="<?= e($p['image']) ?>" alt="" style="width: 44px; height: 44px; object-fit: contain;"></td>
                <td><?= e($p['name']) ?><br><small style="color: var(--text-muted);"><?= e($p['sku']) ?></small></td>
                <td><?= e($p['category']) ?></td>
                <td style="font-weight: 700; color: var(--accent-red);"><?= vnd($p['price']) ?></td>
                <td><?= (int)$p['stock'] ?></td>
                <td>
                  <form action="admin.php" method="post" onsubmit="return confirm('Xóa sản phẩm này?');">
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-outline" style="padding: 4px 10px; color: var(--accent-red);">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

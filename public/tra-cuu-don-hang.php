<?php
require_once dirname(__DIR__) . '/config/connect.php';

$orderQuery = trim((string)($_GET['order_query'] ?? ''));
$orders     = [];

if ($orderQuery !== '') {
    $idNum = ctype_digit(ltrim($orderQuery, '#')) ? (int)ltrim($orderQuery, '#') : 0;
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = :id OR phone = :ph OR email = :em ORDER BY order_date DESC');
    $st->execute([':id' => $idNum, ':ph' => $orderQuery, ':em' => $orderQuery]);
    $orders = $st->fetchAll();
} elseif (!empty($_SESSION['user'])) {
    // Nếu khách đã đăng nhập thì tự động hiện toàn bộ đơn hàng của tài khoản đó
    $st = $pdo->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY order_date DESC');
    $st->execute([':uid' => (int)$_SESSION['user']['id']]);
    $orders = $st->fetchAll();
}

// Nạp chi tiết sản phẩm + mã Seri cho từng đơn
$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid');
foreach ($orders as &$o) {
    $itemStmt->execute([':oid' => (int)$o['id']]);
    $o['items'] = $itemStmt->fetchAll();
}
unset($o);

$pageTitle = 'Tra cứu đơn hàng - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container" style="max-width: 960px;">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Tra cứu đơn hàng</strong>
    </div>

    <section class="card-box">
      <h1 style="font-size: 24px; color: var(--nav-blue); margin-bottom: 8px;">
        <i class="ri-file-search-line" style="color: var(--accent-red);"></i> Tra cứu đơn hàng
      </h1>
      <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 16px;">
        Nhập <strong>Mã đơn hàng</strong> (VD: <code>9</code>), <strong>Số điện thoại</strong> hoặc <strong>Email</strong> để kiểm tra tình trạng giao hàng &amp; thanh toán.
      </p>

      <form action="tra-cuu-don-hang.php" method="get" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="order_query" value="<?= e($orderQuery) ?>" class="form-control" style="flex: 1; min-width: 240px;" required placeholder="Nhập mã đơn hàng, số điện thoại hoặc email...">
        <button type="submit" class="btn btn-navy"><i class="ri-search-line"></i> Tra cứu ngay</button>
        <?php if ($orderQuery !== ''): ?>
          <a href="tra-cuu-don-hang.php" class="btn btn-outline">Xóa lọc</a>
        <?php endif; ?>
      </form>
    </section>

    <?php if ($orderQuery === '' && !empty($_SESSION['user'])): ?>
      <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">
        Đơn hàng của tài khoản <strong><?= e($_SESSION['user']['name']) ?></strong> (<?= count($orders) ?> đơn)
      </h2>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
      <?php if ($orderQuery !== '' || !empty($_SESSION['user'])): ?>
        <div class="card-box" style="text-align: center; color: var(--text-muted); padding: 36px;">
          Không tìm thấy đơn hàng nào phù hợp.
        </div>
      <?php endif; ?>
    <?php else: ?>
      <?php foreach ($orders as $o): ?>
        <section class="card-box js-order-row">
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-light);">
            <div>
              <strong style="font-size: 18px; color: var(--nav-blue);">Đơn hàng #<?= (int)$o['id'] ?></strong>
              <span style="color: var(--text-muted); font-size: 13.5px; margin-left: 10px;">Ngày đặt: <?= e($o['order_date']) ?></span>
            </div>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
              <span style="padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; background: #dbeafe; color: #1e40af;" class="js-order-status"><?= e($o['status']) ?></span>
              <span style="padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; background: <?= $o['payment_status'] === 'Đã thanh toán' ? '#dcfce7; color: #166534;' : '#fef3c7; color: #92400e;' ?>" class="js-payment-status"><?= e($o['payment_status']) ?></span>
              <?php if ($o['status'] === 'Chờ xử lý'): ?>
                <button type="button" class="btn btn-outline js-cancel-order" data-order-id="<?= (int)$o['id'] ?>" style="padding: 4px 12px; font-size: 13px; color: var(--accent-red); border-color: var(--accent-red);">
                  Hủy đơn
                </button>
              <?php endif; ?>
            </div>
          </div>

          <p style="font-size: 14px; margin-bottom: 12px;">
            <strong>Người nhận:</strong> <?= e($o['full_name']) ?> — <?= e($o['phone']) ?> |
            <strong>Địa chỉ:</strong> <?= e($o['address']) ?>, <?= e($o['district']) ?>, <?= e($o['city']) ?> |
            <strong>Thanh toán:</strong> <?= e($o['payment_method']) ?>
          </p>

          <?php if (!empty($o['items'])): ?>
            <div class="table-responsive">
              <table class="styled-table">
                <thead>
                  <tr><th>Sản phẩm</th><th>Mã Seri bảo hành</th><th>Hạn BH</th><th>SL</th><th>Giá</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($o['items'] as $it): ?>
                    <tr>
                      <td><?= e($it['product_name']) ?></td>
                      <td>
                        <code><?= e($it['serial_number']) ?></code>
                        <?php if (!empty($it['serial_number'])): ?>
                          <a href="kiem-tra-bao-hanh.php?q=<?= urlencode($it['serial_number']) ?>" style="color: var(--link-blue); font-size: 12.5px; margin-left: 6px;">Kiểm tra BH</a>
                        <?php endif; ?>
                      </td>
                      <td><?= e($it['warranty_expire_date'] ?: '—') ?></td>
                      <td><?= (int)$it['quantity'] ?></td>
                      <td style="font-weight: 600;"><?= vnd($it['price']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>

          <div style="text-align: right; margin-top: 12px; font-size: 16px;">
            Tổng cộng: <strong style="color: var(--accent-red);"><?= vnd($o['final_total']) ?></strong>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

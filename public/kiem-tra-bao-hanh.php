<?php
require_once dirname(__DIR__) . '/config/connect.php';

$query   = trim((string)($_GET['q'] ?? ($_GET['serial'] ?? '')));
$results = [];

if ($query !== '') {
    $idNum = ctype_digit(ltrim($query, '#')) ? (int)ltrim($query, '#') : 0;
    $st = $pdo->prepare(
        'SELECT oi.*, o.order_date, o.full_name, o.phone, o.status AS order_status, p.brand, p.warranty
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.serial_number = :sn OR oi.order_id = :oid
         ORDER BY oi.id ASC'
    );
    $st->execute([':sn' => $query, ':oid' => $idNum]);
    $results = $st->fetchAll();
}

$pageTitle = 'Kiểm tra bảo hành - Shop Cầu Lông';
require BASE_PATH . '/src/Views/partials/header.php';
?>

<main class="page-main">
  <div class="container" style="max-width: 860px;">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> / <strong>Kiểm tra bảo hành</strong>
    </div>

    <section class="card-box">
      <h1 style="font-size: 24px; color: var(--nav-blue); margin-bottom: 8px;">
        <i class="ri-shield-check-line" style="color: var(--accent-red);"></i> Kiểm tra bảo hành điện tử
      </h1>
      <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 16px;">
        Nhập <strong>Mã số Seri sản phẩm</strong> (VD: <code>SCL-2026-000901</code>) hoặc <strong>Mã đơn hàng</strong> (VD: <code>9</code>) để kiểm tra thời hạn bảo hành chính hãng.
      </p>

      <form action="kiem-tra-bao-hanh.php" method="get" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="q" value="<?= e($query) ?>" class="form-control" style="flex: 1; min-width: 240px;" required placeholder="Nhập mã Seri hoặc mã đơn hàng...">
        <button type="submit" class="btn btn-red"><i class="ri-shield-check-line"></i> Kiểm tra ngay</button>
      </form>
    </section>

    <?php if ($query !== ''): ?>
      <?php if (empty($results)): ?>
        <div class="card-box" style="text-align: center; color: var(--accent-red); padding: 36px;">
          Không tìm thấy thông tin bảo hành cho mã <strong><?= e($query) ?></strong>.
        </div>
      <?php else: ?>
        <section class="card-box">
          <h2 style="font-size: 18px; color: var(--nav-blue); margin-bottom: 14px;">Kết quả tra cứu bảo hành (<?= count($results) ?> sản phẩm)</h2>
          <div class="table-responsive">
            <table class="styled-table">
              <thead>
                <tr>
                  <th>Sản phẩm</th>
                  <th>Mã Seri</th>
                  <th>Khách hàng</th>
                  <th>Ngày mua</th>
                  <th>Hạn bảo hành</th>
                  <th>Tình trạng</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($results as $r):
                  $hasExpire = !empty($r['warranty_expire_date']);
                  $isValid   = $hasExpire && strtotime($r['warranty_expire_date']) >= strtotime('today');
                ?>
                  <tr>
                    <td><strong><?= e($r['product_name']) ?></strong><br><small style="color: var(--text-muted);">Đơn #<?= (int)$r['order_id'] ?> | <?= e($r['warranty'] ?: '12 tháng') ?></small></td>
                    <td><code><?= e($r['serial_number']) ?></code></td>
                    <td><?= e($r['full_name']) ?><br><small><?= e($r['phone']) ?></small></td>
                    <td><?= e(date('d/m/Y', strtotime($r['order_date']))) ?></td>
                    <td><strong><?= $hasExpire ? e(date('d/m/Y', strtotime($r['warranty_expire_date']))) : 'Không áp dụng' ?></strong></td>
                    <td>
                      <?php if (!$hasExpire): ?>
                        <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #92400e;">Không BH</span>
                      <?php elseif ($isValid): ?>
                        <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #166534;">Còn bảo hành</span>
                      <?php else: ?>
                        <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #991b1b;">Hết bảo hành</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require BASE_PATH . '/src/Views/partials/footer.php'; ?>

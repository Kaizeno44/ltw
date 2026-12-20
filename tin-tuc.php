<?php
require_once __DIR__ . '/connect.php';

// Tự tạo bảng news trong MySQL nếu chưa tồn tại (không cần import SQL thủ công)
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        image VARCHAR(500) NOT NULL,
        category VARCHAR(100) NOT NULL DEFAULT "Kiến thức cầu lông",
        summary TEXT NOT NULL,
        content LONGTEXT NOT NULL,
        views INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

// Tự động làm mới dữ liệu tin tức nếu bảng đang trống hoặc còn dùng ảnh banner cũ
$totalNews   = (int)$pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();
$hasOldImage = (int)$pdo->query("SELECT COUNT(*) FROM news WHERE image LIKE 'assets/images/banners/%'")->fetchColumn();

if ($totalNews === 0 || $hasOldImage > 0) {
    if ($hasOldImage > 0) {
        $pdo->exec('TRUNCATE TABLE news');
    }

    $seedNews = [
        [
            'title'    => 'Đánh giá Li-Ning Axforce 100 Max (Gen 2 - 2026): Siêu phẩm tấn công thế hệ mới',
            'image'    => 'assets/images/news/news-1.jpg',
            'category' => 'Đánh giá sản phẩm',
            'summary'  => 'Phiên bản nâng cấp Axforce 100 Max Gen 2 năm 2026 gây ấn tượng với vùng đánh hiệu quả rộng, cảm giác tiếp xúc cầu rõ nét và độ ổn định vượt trội.',
            'content'  => '<h3>1. Nâng cấp khung vợt và cảm giác cầu</h3><p><strong>Li-Ning Axforce 100 Max (Gen 2 - 2026)</strong> tiếp tục khẳng định vị thế trong phân khúc vợt tấn công cao cấp. Khung vợt được tinh chỉnh khí động học giúp giảm lực cản gió nhưng vẫn giữ độ đầm đầu đặc trưng của dòng Axforce.</p><h3>2. Trải nghiệm thực tế trên sân</h3><ul><li><strong>Đập cầu (Smash):</strong> Cầu đi cắm, nặng và giữ quỹ đạo rất ổn định ngay cả khi đánh lệch tâm nhẹ nhờ vùng điểm ngọt mở rộng.</li><li><strong>Phông cầu &amp; điều cầu:</strong> Cảm giác tiếp xúc cầu rõ ràng, trợ lực tốt ở những pha đẩy cầu sâu cuối sân.</li><li><strong>Phản tạt:</strong> Linh hoạt hơn thế hệ đầu, dễ xoay trở trong các tình huống đôi công nhanh.</li></ul><p><strong>Đối tượng phù hợp:</strong> Người chơi trình độ trung bình khá trở lên, yêu thích lối đánh thiên công uy lực và muốn nâng cấp từ dòng Axforce 80/90.</p><p><em>Nguồn tham khảo: Tổng hợp tin tức cầu lông 2026 (FBShop).</em></p>',
            'views'    => 542,
        ],
        [
            'title'    => 'Nên chọn Yonex Astrox 99 Tour hay Astrox 100 Tour VA 2026?',
            'image'    => 'assets/images/news/news-2.png',
            'category' => 'Đánh giá sản phẩm',
            'summary'  => 'So sánh chi tiết 2 siêu phẩm tầm trung - cao cấp hot nhất của Yonex: cây nào dễ thuần hơn, cây nào đập cầu uy lực hơn cho lông thủ phong trào?',
            'content'  => '<h3>1. Điểm giống nhau giữa hai phiên bản Tour</h3><p>Cả <strong>Yonex Astrox 99 Tour</strong> và <strong>Yonex Astrox 100 Tour VA</strong> đều thừa hưởng công nghệ cốt lõi Rotational Generator System cùng vật liệu Namd từ dòng Pro, mang lại trải nghiệm gần sát bản cao cấp với mức giá dễ tiếp cận hơn.</p><h3>2. Khác biệt khi ra sân</h3><ul><li><strong>Yonex Astrox 99 Tour:</strong> Đầu vợt nặng hơn, thân cứng trung bình, nổi bật ở những cú đập đơn uy lực và phông cầu đầm tay.</li><li><strong>Yonex Astrox 100 Tour VA:</strong> Đũa vợt thanh mảnh hơn, tốc độ vung nhanh và thoát cầu gọn, cực kỳ lợi hại trong đánh đôi ở vị trí cầu sau lẫn phản tạt nhanh.</li></ul><h3>3. Lời khuyên lựa chọn</h3><p>Nếu bạn chuyên đánh đơn hoặc thích cảm giác đầm đầu tối đa, hãy chọn <strong>Astrox 99 Tour</strong>. Nếu bạn đánh đôi thường xuyên và muốn tốc độ vung linh hoạt hơn, <strong>Astrox 100 Tour VA</strong> là lựa chọn sáng giá nhất 2026.</p><p><em>Nguồn tham khảo: Tổng hợp tin tức cầu lông 2026 (FBShop).</em></p>',
            'views'    => 618,
        ],
        [
            'title'    => 'Review Li-Ning Bladex 900 Pink (Gen 2): Vợt tốc độ phản tạt đẹp mê mẩn',
            'image'    => 'assets/images/news/news-3.jpg',
            'category' => 'Đánh giá sản phẩm',
            'summary'  => 'Sở hữu phối màu hồng nổi bật cùng thiết kế khung vát khí động học, Bladex 900 Pink Gen 2 là vũ khí hoàn hảo cho lối đánh tốc độ và tì đè trên lưới.',
            'content'  => '<h3>1. Ngoại hình nổi bật trên sân đấu</h3><p><strong>Li-Ning Bladex 900 Pink (Gen 2)</strong> thu hút mọi ánh nhìn nhờ phối màu hồng - trắng tinh tế, lớp sơn lì sắc nét kết hợp họa tiết năng động phù hợp cho cả nam và nữ yêu thích phong cách trẻ trung.</p><h3>2. Hiệu năng thi đấu thực tế</h3><ul><li><strong>Tốc độ vung vợt:</strong> Khung vợt dạng lưỡi kiếm (Sharp Wind Frame) xé gió cực nhanh, giúp bắt lưới và chặn cầu gần như tức thì.</li><li><strong>Phòng thủ &amp; phản tạt:</strong> Đầu vợt cân bằng nhẹ, xoay chuyển giữa thuận tay và trái tay rất mượt mà.</li><li><strong>Cầu trên lưới:</strong> Cho độ chính xác cao khi bỏ nhỏ, kéo lưới và chớp thời cơ dứt điểm nhanh.</li></ul><p><em>Nguồn tham khảo: Tổng hợp tin tức cầu lông 2026 (FBShop).</em></p>',
            'views'    => 429,
        ],
        [
            'title'    => 'Sân cầu lông Mỹ Đình Hà Nội: Review chi tiết chất lượng thảm sân và giá thuê',
            'image'    => 'assets/images/news/news-4.webp',
            'category' => 'Sân cầu lông',
            'summary'  => 'Cập nhật đánh giá thực tế về mặt thảm PVC, hệ thống đèn LED chống chói, bãi gửi xe và bảng giá thuê theo giờ tại cụm sân cầu lông Mỹ Đình.',
            'content'  => '<h3>1. Cơ sở vật chất &amp; mặt sân thi đấu</h3><p>Cụm <strong>sân cầu lông Mỹ Đình (Hà Nội)</strong> được đầu tư bài bản với thảm PVC chuyên dụng độ bám tốt, khoảng cách giữa các sân rộng rãi giúp người chơi di chuyển thoải mái không lo va chạm.</p><h3>2. Hệ thống ánh sáng &amp; tiện ích</h3><ul><li><strong>Đèn chiếu sáng:</strong> Bố trí dọc hai bên sân, hạn chế tối đa tình trạng chói mắt khi ngửa mặt đập cầu hay phông cầu cao.</li><li><strong>Tiện ích đi kèm:</strong> Có quầy nước giải khát, dịch vụ căng vợt lấy liền, nhà vệ sinh sạch sẽ và bãi đỗ xe máy, ô tô rộng rãi.</li></ul><h3>3. Mức giá tham khảo</h3><p>Giá thuê sân dao động linh hoạt theo khung giờ sáng/chiều và giờ vàng buổi tối, phù hợp cho cả nhóm sinh viên lẫn CLB phong trào đặt cố định theo tháng.</p><p><em>Nguồn tham khảo: Hệ thống tin tức sân cầu lông (ShopVNB).</em></p>',
            'views'    => 315,
        ],
        [
            'title'    => 'Khám phá Nice Badminton TP.HCM: Cụm sân cầu lông chất lượng cao cho lông thủ',
            'image'    => 'assets/images/news/news-5.webp',
            'category' => 'Sân cầu lông',
            'summary'  => 'Không gian trần cao thoáng mát, thảm đạt chuẩn thi đấu cùng nhiều tiện ích hiện đại giúp Nice Badminton trở thành điểm hẹn quen thuộc tại TP.HCM.',
            'content'  => '<h3>1. Không gian rộng thoáng, trần cao đạt chuẩn</h3><p><strong>Nice Badminton TP.HCM</strong> nổi bật nhờ thiết kế nhà thi đấu trần cao, thông gió tốt, giữ không khí mát mẻ ngay cả vào khung giờ cao điểm buổi tối.</p><h3>2. Điểm cộng được người chơi đánh giá cao</h3><ul><li><strong>Thảm sân mới, êm chân:</strong> Giảm áp lực lên khớp gối và cổ chân khi bật nhảy liên tục.</li><li><strong>Khu vực nghỉ ngơi tiện nghi:</strong> Ghế chờ rộng rãi, có wifi miễn phí và quầy phụ kiện cầu lông (quấn cán, ống cầu, nước điện giải).</li><li><strong>Đặt sân nhanh chóng:</strong> Hỗ trợ đặt lịch vãng lai và cố định theo tuần rất thuận tiện.</li></ul><p><em>Nguồn tham khảo: Hệ thống tin tức sân cầu lông (ShopVNB).</em></p>',
            'views'    => 287,
        ],
        [
            'title'    => 'Sôi nổi Giải Cầu Lông Phong Trào Mở Rộng 2026: Quy tụ hàng trăm lông thủ tranh tài',
            'image'    => 'assets/images/news/news-6.jpg',
            'category' => 'Tin tức & Giải đấu',
            'summary'  => 'Không khí thi đấu cuồng nhiệt với nhiều nội dung đôi nam, đôi nữ, đôi nam nữ và những pha cầu mãn nhãn góp phần thúc đẩy phong trào cầu lông toàn quốc.',
            'content'  => '<h3>1. Sân chơi giao lưu đẳng cấp cho cộng đồng lông thủ</h3><p><strong>Giải Cầu Lông Phong Trào Mở Rộng</strong> mùa giải mới đã chính thức khởi tranh với sự góp mặt của đông đảo VĐV phong trào, các CLB sinh viên và người yêu cầu lông từ nhiều tỉnh thành.</p><h3>2. Các nội dung thi đấu hấp dẫn</h3><ul><li><strong>Đôi Nam &amp; Đôi Nam Nữ:</strong> Chia bảng theo trình độ giúp các cặp đôi có những trận cầu cân tài cân sức.</li><li><strong>Cơ cấu giải thưởng giá trị:</strong> Bao gồm cúp lưu niệm, huy chương, tiền thưởng và nhiều phần quà vợt, giày cầu lông chính hãng.</li></ul><p>Giải đấu không chỉ là nơi rèn luyện bản lĩnh thi đấu mà còn kết nối cộng đồng đam mê cầu lông ngày càng lớn mạnh.</p><p><em>Nguồn tham khảo: Tổng hợp sự kiện cầu lông 2026 (FBShop).</em></p>',
            'views'    => 396,
        ],
    ];

    $ins = $pdo->prepare('INSERT INTO news (title, image, category, summary, content, views) VALUES (:t, :img, :cat, :sum, :cnt, :v)');
    foreach ($seedNews as $n) {
        $ins->execute([
            ':t'   => $n['title'],
            ':img' => $n['image'],
            ':cat' => $n['category'],
            ':sum' => $n['summary'],
            ':cnt' => $n['content'],
            ':v'   => $n['views'],
        ]);
    }
}

$activePage = 'news';
$articleId  = (int)($_GET['id'] ?? 0);
$catFilter  = trim((string)($_GET['category'] ?? ''));

$article = null;
$related = [];
$articles = [];
$categories = $pdo->query('SELECT DISTINCT category FROM news ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

if ($articleId > 0) {
    $st = $pdo->prepare('SELECT * FROM news WHERE id = :id LIMIT 1');
    $st->execute([':id' => $articleId]);
    $article = $st->fetch() ?: null;

    if ($article) {
        $pdo->prepare('UPDATE news SET views = views + 1 WHERE id = :id')->execute([':id' => $articleId]);
        $article['views'] = (int)$article['views'] + 1;

        $rel = $pdo->prepare('SELECT * FROM news WHERE id <> :id ORDER BY created_at DESC LIMIT 3');
        $rel->execute([':id' => $articleId]);
        $related = $rel->fetchAll();
    }
}

if (!$article) {
    if ($catFilter !== '') {
        $st = $pdo->prepare('SELECT * FROM news WHERE category = :c ORDER BY id DESC');
        $st->execute([':c' => $catFilter]);
        $articles = $st->fetchAll();
    } else {
        $articles = $pdo->query('SELECT * FROM news ORDER BY id DESC')->fetchAll();
    }
}

$pageTitle = $article ? ($article['title'] . ' - Tin tức Shop Cầu Lông') : 'Tin tức & Kiến thức Cầu Lông - Shop Cầu Lông';
require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Trang chủ</a> /
      <?php if ($article): ?>
        <a href="tin-tuc.php">Tin tức</a> / <strong><?= e($article['title']) ?></strong>
      <?php else: ?>
        <strong>Tin tức &amp; Kiến thức cầu lông</strong>
      <?php endif; ?>
    </div>

    <?php if ($article): ?>
      <!-- CHI TIẾT BÀI VIẾT -->
      <article class="card-box" style="max-width: 900px; margin: 0 auto 28px;">
        <span style="display: inline-block; padding: 4px 12px; border-radius: 999px; background: #fff7ed; color: #ea580c; font-size: 12.5px; font-weight: 700; margin-bottom: 10px;">
          <?= e($article['category']) ?>
        </span>
        <h1 style="font-size: 28px; color: var(--nav-blue); line-height: 1.3; margin-bottom: 10px;">
          <?= e($article['title']) ?>
        </h1>
        <div style="font-size: 13.5px; color: var(--text-muted); margin-bottom: 18px;">
          <i class="ri-calendar-line"></i> <?= e(date('d/m/Y', strtotime($article['created_at']))) ?>
          &nbsp;|&nbsp; <i class="ri-eye-line"></i> <?= (int)$article['views'] ?> lượt xem
        </div>

        <img src="<?= e($article['image']) ?>" alt="<?= e($article['title']) ?>" style="width: 100%; max-height: 400px; object-fit: cover; border-radius: 12px; margin-bottom: 22px;">

        <div class="rich-content" style="font-size: 15.5px; line-height: 1.8; color: #334155;">
          <?= sanitize_html($article['content']) ?>
        </div>

        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border-light);">
          <a href="tin-tuc.php" class="btn btn-outline"><i class="ri-arrow-left-line"></i> Quay lại danh sách tin tức</a>
          <a href="san-pham.php" class="btn btn-red" style="margin-left: 8px;">Khám phá sản phẩm ngay</a>
        </div>
      </article>

      <?php if (!empty($related)): ?>
        <section style="max-width: 900px; margin: 0 auto;">
          <div class="section-heading">
            <h2>Bài viết <span>liên quan</span></h2>
          </div>
          <div class="product-grid" style="grid-template-columns: repeat(3, 1fr);">
            <?php foreach ($related as $r): ?>
              <article class="product-card" style="text-align: left; padding: 0; overflow: hidden;">
                <a href="tin-tuc.php?id=<?= (int)$r['id'] ?>">
                  <img src="<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>" style="width: 100%; height: 160px; object-fit: cover;">
                  <div style="padding: 14px;">
                    <div style="font-size: 12px; color: var(--accent-red); font-weight: 700; margin-bottom: 6px;"><?= e($r['category']) ?></div>
                    <h3 style="font-size: 15px; color: var(--nav-blue); line-height: 1.4;"><?= e($r['title']) ?></h3>
                  </div>
                </a>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

    <?php else: ?>
      <!-- DANH SÁCH TIN TỨC -->
      <div class="section-heading">
        <h2>Tin tức &amp; Kiến thức <span>cầu lông</span></h2>
      </div>

      <div class="filter-tabs">
        <a href="tin-tuc.php" class="filter-tab <?= $catFilter === '' ? 'active' : '' ?>">Tất cả</a>
        <?php foreach ($categories as $c): ?>
          <a href="tin-tuc.php?category=<?= urlencode($c) ?>" class="filter-tab <?= $catFilter === $c ? 'active' : '' ?>">
            <?= e($c) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="product-grid" style="grid-template-columns: repeat(3, 1fr);">
        <?php foreach ($articles as $a): ?>
          <article class="product-card" style="text-align: left; padding: 0; overflow: hidden;">
            <a href="tin-tuc.php?id=<?= (int)$a['id'] ?>" style="display: flex; flex-direction: column; height: 100%;">
              <img src="<?= e($a['image']) ?>" alt="<?= e($a['title']) ?>" style="width: 100%; height: 195px; object-fit: cover;">
              <div style="padding: 16px; display: flex; flex-direction: column; flex: 1;">
                <div style="display: flex; justify-content: space-between; font-size: 12px; color: var(--text-muted); margin-bottom: 8px;">
                  <span style="color: var(--accent-red); font-weight: 700;"><?= e($a['category']) ?></span>
                  <span><i class="ri-eye-line"></i> <?= (int)$a['views'] ?></span>
                </div>
                <h3 style="font-size: 16px; color: var(--nav-blue); line-height: 1.4; margin-bottom: 8px;"><?= e($a['title']) ?></h3>
                <p style="font-size: 13.5px; color: var(--text-muted); line-height: 1.55; margin-bottom: 14px; flex: 1;"><?= e($a['summary']) ?></p>
                <span style="color: var(--accent-red); font-weight: 700; font-size: 13.5px;">Đọc chi tiết <i class="ri-arrow-right-line"></i></span>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

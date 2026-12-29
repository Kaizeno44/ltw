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

        <img src="<?= e($article['image']) ?>" alt="<?= e($article['title']) ?>" style="width: 100%; max-height: 400px; object-fit: cover; border-radius: 8px; margin-bottom: 22px;">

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
          <div class="news-grid">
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

      <div class="news-grid">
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

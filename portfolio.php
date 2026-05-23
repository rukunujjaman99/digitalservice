<?php
$pageKey = 'portfolio';
$pageTitle = 'Portfolio';
require_once __DIR__ . '/includes/functions.php';

$cat = trim($_GET['cat'] ?? '');
if ($cat !== '') {
    $projects = safe_query(
        "SELECT * FROM projects WHERE status='active' AND category=? ORDER BY is_featured DESC, id DESC",
        [$cat]
    );
} else {
    $projects = safe_query("SELECT * FROM projects WHERE status='active' ORDER BY is_featured DESC, id DESC");
}
$catRows = safe_query("SELECT DISTINCT category FROM projects WHERE status='active' AND category<>''");
$cats = array_column($catRows, 'category');

include __DIR__ . '/includes/header.php';
?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('portfolio_tag','Our work')) ?></span>
    <h2><?= e(content('portfolio_title','Selected projects.')) ?></h2>
    <?php $sub = content('portfolio_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  </div>

  <?php if ($cats): ?>
    <div class="flex gap mb-3" style="justify-content:center;flex-wrap:wrap">
      <a class="btn btn-ghost btn-sm <?= $cat===''?'btn-primary':'' ?>" href="?">All</a>
      <?php foreach ($cats as $c): ?>
        <a class="btn btn-ghost btn-sm <?= $cat===$c?'btn-primary':'' ?>" href="?cat=<?= e($c) ?>"><?= e($c) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!$projects): ?>
    <p class="muted" style="text-align:center">No projects in this category yet.</p>
  <?php else: ?>
    <div class="proj-grid">
      <?php foreach ($projects as $p): ?>
        <a class="proj reveal" href="<?= BASE_URL ?>/project.php?slug=<?= e($p['slug']) ?>">
          <div class="cover <?= empty($p['cover_image']) ? 'empty' : '' ?>">
            <?php if (!empty($p['cover_image'])): ?>
              <img src="<?= e(upload_url($p['cover_image'], 'projects')) ?>" alt="">
            <?php endif; ?>
            <span class="arrow">→</span>
          </div>
          <div class="body">
            <div class="meta"><?= e($p['category'] ?: 'Project') ?> · <?= e($p['client'] ?: '—') ?></div>
            <h3><?= e($p['title']) ?></h3>
            <p><?= e(mb_strimwidth($p['short_desc'] ?? '', 0, 120, '…')) ?></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<div id="lightbox" class="lightbox"><img alt=""></div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
$pageKey = 'portfolio';
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    redirect(BASE_URL . '/portfolio.php');
}
$rows = safe_query("SELECT * FROM projects WHERE slug=? AND status='active'", [$slug]);
$p = $rows[0] ?? null;
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section container"><h2>Project not found.</h2>'
       . '<p class="muted">It may have been removed or unpublished.</p>'
       . '<a class="btn btn-primary" href="' . BASE_URL . '/portfolio.php">Back to portfolio</a></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $p['title'];

$gallery = [];
if (!empty($p['gallery_json'])) {
    $j = json_decode($p['gallery_json'], true);
    if (is_array($j)) {
        $gallery = $j;
    }
}

/* Related projects (same category) */
$related = [];
if (!empty($p['category'])) {
    $related = safe_query(
        "SELECT * FROM projects WHERE status='active' AND category=? AND id<>?
         ORDER BY id DESC LIMIT 3",
        [$p['category'], (int)$p['id']]
    );
}

include __DIR__ . '/includes/header.php';
?>
<section class="section container">
  <div class="proj-hero reveal">
    <div class="meta" style="font-family:var(--mono);font-size:.78rem;color:var(--accent);text-transform:uppercase;letter-spacing:.15em;margin-bottom:8px">
      <?= e($p['category'] ?: 'Project') ?>
    </div>
    <h1 style="font-size:clamp(2rem,4vw,3rem);letter-spacing:-.02em;margin:0"><?= e($p['title']) ?></h1>
    <p class="muted" style="font-size:1.1rem;margin-top:14px;max-width:720px"><?= e($p['short_desc'] ?? '') ?></p>
    <div class="meta-row">
      <?php if (!empty($p['client'])): ?><span>Client:<b><?= e($p['client']) ?></b></span><?php endif; ?>
      <?php if (!empty($p['tech_stack'])): ?><span>Stack:<b><?= e($p['tech_stack']) ?></b></span><?php endif; ?>
      <?php if (!empty($p['completed_on'])): ?><span>Delivered:<b><?= e(date('M Y', strtotime($p['completed_on']))) ?></b></span><?php endif; ?>
      <?php if (!empty($p['project_url'])): ?>
        <span>Live:<b><a href="<?= e($p['project_url']) ?>" target="_blank" rel="noopener"
          style="color:var(--accent)">Visit ↗</a></b></span>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($p['cover_image'])): ?>
    <img class="proj-cover reveal" src="<?= e(upload_url($p['cover_image'], 'projects')) ?>" alt="<?= e($p['title']) ?>">
  <?php endif; ?>

  <div class="grid grid-2 reveal" style="gap:48px;align-items:start">
    <div>
      <span class="tag">Overview</span>
      <div style="color:var(--ink);line-height:1.75;margin-top:14px;font-size:1.05rem">
        <?= nl2br(e($p['description'] ?? '')) ?>
      </div>
    </div>
    <div>
      <span class="tag">Details</span>
      <div class="card" style="margin-top:14px">
        <?php if (!empty($p['client'])): ?><p><span class="muted">Client</span><br><b><?= e($p['client']) ?></b></p><?php endif; ?>
        <?php if (!empty($p['category'])): ?><p><span class="muted">Category</span><br><b><?= e($p['category']) ?></b></p><?php endif; ?>
        <?php if (!empty($p['tech_stack'])): ?><p><span class="muted">Tech stack</span><br><b><?= e($p['tech_stack']) ?></b></p><?php endif; ?>
        <?php if (!empty($p['completed_on'])): ?><p><span class="muted">Completed</span><br><b><?= e(date('F Y', strtotime($p['completed_on']))) ?></b></p><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($gallery): ?>
    <h2 style="margin-top:48px" class="reveal">Gallery</h2>
    <div class="proj-gallery reveal">
      <?php foreach ($gallery as $g):
        $url = upload_url($g, 'projects'); ?>
        <img src="<?= e($url) ?>" alt="" data-lightbox="<?= e($url) ?>">
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($related): ?>
    <div style="margin-top:64px">
      <h2 class="reveal" style="margin-bottom:24px">More <?= e($p['category']) ?> projects</h2>
      <div class="proj-grid">
        <?php foreach ($related as $r): ?>
          <a class="proj reveal" href="<?= BASE_URL ?>/project.php?slug=<?= e($r['slug']) ?>">
            <div class="cover <?= empty($r['cover_image']) ? 'empty' : '' ?>">
              <?php if (!empty($r['cover_image'])): ?>
                <img src="<?= e(upload_url($r['cover_image'], 'projects')) ?>" alt="">
              <?php endif; ?>
              <span class="arrow">→</span>
            </div>
            <div class="body">
              <div class="meta"><?= e($r['client'] ?: 'Project') ?></div>
              <h3><?= e($r['title']) ?></h3>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<div id="lightbox" class="lightbox"><img alt=""></div>

<?php include __DIR__ . '/includes/footer.php'; ?>

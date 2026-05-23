<?php
$pageKey = 'privacy';
require_once __DIR__ . '/includes/functions.php';
$page = get_page('privacy');
$pageTitle = $page['title'] ?? ucfirst('privacy');
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="page-hero reveal">
      <span class="kicker">Legal</span>
      <h1><?= e($page['title'] ?? 'privacy') ?></h1>
      <?php if (!empty($page['subtitle'])): ?>
        <p class="lead"><?= e($page['subtitle']) ?></p>
      <?php endif; ?>
    </div>
    <article class="page-body reveal">
      <?= safe_html($page['body_html'] ?? '<p>Page content not configured yet.</p>') ?>
    </article>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

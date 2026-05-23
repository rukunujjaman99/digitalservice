<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    redirect(BASE_URL . '/index.php');
}

$page = get_page($slug);
if (!$page) {
    http_response_code(404);
    $pageTitle = 'Not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section container"><h2>Page not found.</h2>'
       . '<p class="muted">This page may have been removed or is no longer published.</p>'
       . '<a class="btn btn-primary" href="' . BASE_URL . '/index.php">Back to home</a></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageKey = $page['slug'];
$pageTitle = $page['title'];
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="page-hero reveal">
      <span class="kicker">Page</span>
      <h1><?= e($page['title']) ?></h1>
      <?php if (!empty($page['subtitle'])): ?>
        <p class="lead"><?= e($page['subtitle']) ?></p>
      <?php endif; ?>
    </div>

    <?php if (!empty($page['cover_image'])): ?>
      <img class="page-cover reveal" src="<?= e(upload_url($page['cover_image'], 'media')) ?>"
           alt="<?= e($page['title']) ?>">
    <?php endif; ?>

    <article class="page-body reveal">
      <?= safe_html($page['body_html'] ?? '') ?>
    </article>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
$pageKey = "blog";
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
if ($slug !== '') {
    $st = db()->prepare("SELECT * FROM blogs WHERE slug=? AND status='published'");
    $st->execute([$slug]);
    $post = $st->fetch();
    if (!$post) { http_response_code(404); }
    $pageTitle = $post['title'] ?? 'Not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container" style="max-width:780px">';
    if ($post) {
        echo '<span class="tag">// ' . date('M j, Y', strtotime($post['created_at'])) . '</span>';
        echo '<h1 class="mt-1 mb-2">' . e($post['title']) . '</h1>';
        echo '<p class="muted">' . nl2br(e($post['body'])) . '</p>';
        echo '<a class="btn btn-ghost mt-3" href="' . BASE_URL . '/blog.php">← All posts</a>';
    } else {
        echo '<h1>Post not found</h1>';
    }
    echo '</div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = 'Blog';
$posts = db()->query("SELECT * FROM blogs WHERE status='published' ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <span class="tag">// writing</span>
    <h1 class="mt-1 mb-2">From the blog</h1>
    <div class="grid grid-2">
      <?php foreach ($posts as $p): ?>
        <div class="card">
          <span class="tag"><?= date('M j, Y', strtotime($p['created_at'])) ?></span>
          <h3 class="mt-1"><?= e($p['title']) ?></h3>
          <p class="muted"><?= e(mb_strimwidth($p['body'], 0, 140, '…')) ?></p>
          <a class="btn btn-ghost btn-sm mt-2" href="<?= BASE_URL ?>/blog.php?slug=<?= e($p['slug']) ?>">Read more →</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

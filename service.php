<?php
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$st = db()->prepare("SELECT s.*,c.name cat FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.slug=? AND s.status='active'");
$st->execute([$slug]);
$s = $st->fetch();
if (!$s) {
    http_response_code(404);
    $pageTitle = 'Not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><h1>Service not found</h1><a class="btn btn-ghost mt-2" href="' . BASE_URL . '/services.php">Back to services</a></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $s['title'];
$final = (float) $s['price'] - (float) $s['discount'];
$loggedIn = (bool) current_user();
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container grid grid-2" style="align-items:start;gap:46px">
    <div>
      <?php if ($s['image'] && file_exists(__DIR__ . '/uploads/services/' . $s['image'])): ?>
        <img class="svc-img" style="height:300px" src="<?= BASE_URL ?>/uploads/services/<?= e($s['image']) ?>" alt="">
      <?php endif; ?>
      <span class="tag">// <?= e($s['cat'] ?? 'service') ?></span>
      <h1 class="mt-1"><?= e($s['title']) ?></h1>
      <p class="muted mt-2"><?= nl2br(e($s['description'] ?? '')) ?></p>
    </div>
    <div class="card price-card">
      <?php if ($loggedIn): ?>
        <div class="tag">price</div>
        <div class="price" style="font-size:2.2rem">৳<?= money($final) ?>
          <?php if ($s['discount']>0): ?><small>৳<?= money($s['price']) ?></small><?php endif; ?>
        </div>
        <?php if ($s['discount']>0): ?>
          <div class="badge b-completed">Save ৳<?= money($s['discount']) ?></div>
        <?php endif; ?>
        <p class="muted mt-2">Pay with wallet credit, apply points as discount, or checkout via gateway.</p>
        <a class="btn btn-primary btn-block mt-2" href="<?= BASE_URL ?>/user/checkout.php?service=<?= (int)$s['id'] ?>">Order now →</a>
      <?php else: ?>
        <div class="tag">pricing</div>
        <div class="price-locked">
          <div class="lock-ic">🔒</div>
          <h3>Login to see price</h3>
          <p class="muted">Pricing is shown to registered members only. Sign up free to view price, place orders, and earn welcome points.</p>
        </div>
        <a class="btn btn-primary btn-block mt-2" href="<?= BASE_URL ?>/login.php?next=<?= urlencode('/service.php?slug=' . $s['slug']) ?>">Login to see price</a>
        <a class="btn btn-ghost btn-block mt-2" href="<?= BASE_URL ?>/contact.php?service=<?= urlencode($s['title']) ?>">Get a quote →</a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
$pageKey = 'services';
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Services';

$cats = safe_query('SELECT * FROM categories ORDER BY name');
$catId = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;

if ($catId) {
    $services = safe_query(
        "SELECT * FROM services WHERE status='active' AND category_id=? ORDER BY is_featured DESC,id DESC",
        [$catId]
    );
} else {
    $services = safe_query("SELECT * FROM services WHERE status='active' ORDER BY is_featured DESC,id DESC");
}
include __DIR__ . '/includes/header.php';
$loggedIn = (bool) current_user();
?>
<section class="section">
  <div class="container">
    <div class="sec-head reveal">
      <span class="kicker"><?= e(content('services_tag','Catalogue')) ?></span>
      <h2><?= e(content('services_title','Our services')) ?></h2>
      <?php $sub = content('services_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
    </div>

    <div class="flex gap wrap mb-2" style="justify-content:center">
      <a class="pill" style="<?= $catId === 0 ? '' : 'opacity:.5' ?>" href="<?= BASE_URL ?>/services.php">All</a>
      <?php foreach ($cats as $c): ?>
        <a class="pill" style="<?= $catId === (int)$c['id'] ? '' : 'opacity:.5' ?>"
           href="<?= BASE_URL ?>/services.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!$services): ?>
      <div class="alert alert-info">No services in this category yet.</div>
    <?php else: ?>
      <div class="grid grid-3">
        <?php foreach ($services as $s):
            $final = (float) $s['price'] - (float) $s['discount']; ?>
          <div class="card reveal">
            <?php if ($s['image'] && file_exists(__DIR__ . '/uploads/services/' . $s['image'])): ?>
              <img class="svc-img" src="<?= BASE_URL ?>/uploads/services/<?= e($s['image']) ?>" alt="">
            <?php endif; ?>
            <span class="tag">#<?= e(str_pad((string)$s['id'],3,'0',STR_PAD_LEFT)) ?></span>
            <h3><?= e($s['title']) ?></h3>
            <p class="muted"><?= e(mb_strimwidth($s['description'] ?? '',0,100,'…')) ?></p>
            <?php if ($loggedIn): ?>
              <div class="price">৳<?= money($final) ?>
                <?php if ($s['discount']>0): ?><small>৳<?= money($s['price']) ?></small><?php endif; ?>
              </div>
              <a class="btn btn-primary btn-sm btn-block" href="<?= BASE_URL ?>/service.php?slug=<?= e($s['slug']) ?>">View &amp; order</a>
            <?php else: ?>
              <div class="price-mini">
                <span class="lock-ic">🔒</span> Login to see price
              </div>
              <div class="flex gap mt-1">
                <a class="btn btn-primary btn-sm" style="flex:1" href="<?= BASE_URL ?>/login.php?next=<?= urlencode('/service.php?slug=' . $s['slug']) ?>">Login</a>
                <a class="btn btn-ghost btn-sm" style="flex:1" href="<?= BASE_URL ?>/contact.php?service=<?= urlencode($s['title']) ?>">Get quote</a>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
$pageKey = 'about';
$pageTitle = 'About';
require_once __DIR__ . '/includes/functions.php';

$page = get_page('about');
$feats = safe_query("SELECT * FROM features WHERE status='active' ORDER BY sort_order, id");
$ctUsers    = (int) safe_scalar('SELECT COUNT(*) FROM users');
$ctOrders   = (int) safe_scalar('SELECT COUNT(*) FROM orders');
$ctProjects = (int) safe_scalar('SELECT COUNT(*) FROM projects');
$ctRefs     = (int) safe_scalar("SELECT COUNT(*) FROM referrals WHERE status='approved'");
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="page-hero reveal">
      <span class="kicker">About</span>
      <h1><?= e($page['title'] ?? 'About SoftBiz') ?></h1>
      <?php if (!empty($page['subtitle'])): ?>
        <p class="lead"><?= e($page['subtitle']) ?></p>
      <?php endif; ?>
    </div>

    <?php if (!empty($page['cover_image'])): ?>
      <img class="page-cover reveal" src="<?= e(upload_url($page['cover_image'], 'media')) ?>" alt="">
    <?php endif; ?>

    <div class="counter-strip reveal">
      <div class="ct"><div class="num" data-count="<?= $ctUsers ?>">0</div><div class="lbl">Clients</div></div>
      <div class="ct"><div class="num" data-count="<?= $ctOrders ?>">0</div><div class="lbl">Orders</div></div>
      <div class="ct"><div class="num" data-count="<?= $ctProjects ?>">0</div><div class="lbl">Projects</div></div>
      <div class="ct"><div class="num" data-count="<?= $ctRefs ?>">0</div><div class="lbl">Referrals</div></div>
    </div>

    <article class="page-body reveal">
      <?= safe_html($page['body_html'] ?? '') ?>
    </article>

    <?php if ($feats): ?>
      <h2 class="reveal" style="margin-top:56px">Why teams stay with us</h2>
      <div class="grid grid-3" style="margin-top:18px">
        <?php foreach ($feats as $f): ?>
          <div class="feat reveal">
            <div class="ic"><?= e($f['icon'] ?: '▸') ?></div>
            <h3><?= e($f['title']) ?></h3>
            <p><?= e($f['description'] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

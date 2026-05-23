<?php
$pageTitle = 'Buy Services';
$active = 'services.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();
$svc = db()->query("SELECT * FROM services WHERE status='active' ORDER BY is_featured DESC,id DESC")->fetchAll();
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-3">
  <?php foreach ($svc as $s):
      $final = (float) $s['price'] - (float) $s['discount']; ?>
    <div class="card">
      <span class="tag">#<?= e(str_pad((string)$s['id'],3,'0',STR_PAD_LEFT)) ?></span>
      <h3><?= e($s['title']) ?></h3>
      <p class="muted"><?= e(mb_strimwidth($s['description'] ?? '',0,90,'…')) ?></p>
      <div class="price">৳<?= money($final) ?>
        <?php if ($s['discount']>0): ?><small>৳<?= money($s['price']) ?></small><?php endif; ?>
      </div>
      <a class="btn btn-primary btn-sm btn-block" href="<?= BASE_URL ?>/user/checkout.php?service=<?= (int)$s['id'] ?>">Order now</a>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

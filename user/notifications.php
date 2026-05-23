<?php
$pageTitle = 'Notifications';
$active = 'notifications.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

// mark all read on view
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$U['id']]);

$st = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 80');
$st->execute([$U['id']]);
$rows = $st->fetchAll();
include __DIR__ . '/_layout_top.php';
?>
<?php if (!$rows): ?>
  <div class="alert alert-info">No notifications.</div>
<?php else: ?>
  <?php foreach ($rows as $n): ?>
    <div class="card mt-2" style="padding:16px 20px">
      <div class="flex between center">
        <span><?= e($n['message']) ?></span>
        <span class="muted mono" style="font-size:.78rem"><?= date('M j, H:i', strtotime($n['created_at'])) ?></span>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

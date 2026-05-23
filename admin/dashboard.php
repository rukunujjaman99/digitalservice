<?php
$pageTitle = 'Dashboard';
$active = 'dashboard.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();
$pdo = db();
$c = fn(string $q) => (int) $pdo->query($q)->fetchColumn();
$s = fn(string $q) => (float) $pdo->query($q)->fetchColumn();

$users     = $c('SELECT COUNT(*) FROM users');
$orders    = $c('SELECT COUNT(*) FROM orders');
$refs      = $c("SELECT COUNT(*) FROM referrals WHERE status='approved'");
$revenue   = $s("SELECT COALESCE(SUM(final_amount),0) FROM orders WHERE payment_status='paid'");
$walletOut = $s('SELECT COALESCE(SUM(wallet_balance),0) FROM users');
$pendWd    = $c("SELECT COUNT(*) FROM withdrawals WHERE status='pending'");
$pendRef   = $c("SELECT COUNT(*) FROM referrals WHERE status='pending'");
$pendPay   = $c("SELECT COUNT(*) FROM orders WHERE payment_status='pending'");
$activeSvc = $c("SELECT COUNT(*) FROM services WHERE status='active'");
$projects  = $c("SELECT COUNT(*) FROM projects WHERE status='active'");
$totalPts  = $c('SELECT COALESCE(SUM(points),0) FROM users');

$recent = $pdo->query('SELECT o.*,u.name uname FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 8')->fetchAll();
$topRefs = $pdo->query(
    "SELECT u.name, u.referral_code, COUNT(r.id) cnt
       FROM users u LEFT JOIN referrals r ON r.referrer_id=u.id AND r.status='approved'
      GROUP BY u.id HAVING cnt > 0 ORDER BY cnt DESC LIMIT 5"
)->fetchAll();

$h = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$initials = mb_strtoupper(mb_substr($A['name'], 0, 1));

include __DIR__ . '/_layout_top.php';
?>
<div class="dash-greet reveal">
  <div class="ava"><?= e($initials) ?></div>
  <div class="who">
    <h2><?= e($greet) ?>, <?= e(strtok($A['name'], ' ')) ?>.</h2>
    <div class="sub">
      <?= $orders ?> orders · ৳<?= money($revenue) ?> revenue ·
      <?php if ($pendPay > 0): ?>
        <span style="color:var(--accent)"><?= $pendPay ?> pending payment<?= $pendPay === 1 ? '' : 's' ?></span>
      <?php else: ?>
        all payments cleared
      <?php endif; ?>
    </div>
  </div>
  <div class="flex gap">
    <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/content.php">Edit site copy →</a>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/orders.php">Manage orders →</a>
  </div>
</div>

<div class="dash-tiles">
  <div class="dash-tile reveal">
    <div class="lbl">Total revenue</div>
    <div class="val accent">৳<?= money($revenue) ?></div>
    <div class="delta">From paid orders</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Customers</div>
    <div class="val" data-count="<?= $users ?>">0</div>
    <div class="delta"><?= $totalPts ?> points across all users</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Orders</div>
    <div class="val" data-count="<?= $orders ?>">0</div>
    <div class="delta"><?= $pendPay ?> pending payment</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Approved referrals</div>
    <div class="val" data-count="<?= $refs ?>">0</div>
    <div class="delta"><?= $pendRef ?> awaiting review</div>
  </div>
</div>

<div class="grid grid-3 mt-3">
  <div class="dash-tile reveal">
    <div class="lbl">Wallet liability</div>
    <div class="val">৳<?= money($walletOut) ?></div>
    <div class="delta">Outstanding credit owed</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Pending withdrawals</div>
    <div class="val" style="color:<?= $pendWd > 0 ? 'var(--accent)' : 'inherit' ?>"><?= $pendWd ?></div>
    <div class="delta"><a href="<?= BASE_URL ?>/admin/withdrawals.php" style="color:var(--accent)">Review →</a></div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Catalog</div>
    <div class="val"><?= $activeSvc ?> · <?= $projects ?></div>
    <div class="delta">Active services · live projects</div>
  </div>
</div>

<h3 class="mt-3 mb-2">Latest orders</h3>
<div class="table-wrap reveal"><table>
  <tr><th>Order</th><th>User</th><th>Service</th><th>Amount</th><th>Order status</th><th>Payment</th><th>Date</th></tr>
  <?php foreach ($recent as $o): ?>
    <tr>
      <td class="mono"><?= e($o['order_no']) ?></td>
      <td><?= e($o['uname']) ?></td>
      <td><?= e($o['service_title']) ?></td>
      <td class="mono">৳<?= money($o['final_amount']) ?></td>
      <td><span class="badge b-<?= e($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
      <td><span class="badge b-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
      <td class="muted" style="font-size:.85rem"><?= date('M j', strtotime($o['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No orders yet.</td></tr><?php endif; ?>
</table></div>

<?php if ($topRefs): ?>
  <h3 class="mt-3 mb-2">Top referrers</h3>
  <div class="grid grid-3">
    <?php foreach ($topRefs as $r): ?>
      <div class="dash-tile reveal">
        <div class="lbl"><?= e($r['name']) ?></div>
        <div class="val"><?= (int)$r['cnt'] ?></div>
        <div class="delta mono" style="font-size:.7rem"><?= e($r['referral_code']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/_layout_bottom.php'; ?>

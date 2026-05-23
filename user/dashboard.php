<?php
$pageTitle = 'Overview';
$active = 'dashboard.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

$pdo = db();
$g = function (string $sql, array $p = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s->fetchColumn();
};

$totalOrders = (int) $g('SELECT COUNT(*) FROM orders WHERE user_id=?', [$U['id']]);
$totalSpent  = (float) $g("SELECT COALESCE(SUM(final_amount),0) FROM orders WHERE user_id=? AND payment_status='paid'", [$U['id']]);
$refCount    = (int) $g("SELECT COUNT(*) FROM referrals WHERE referrer_id=? AND status='approved'", [$U['id']]);
$pendingRef  = (int) $g("SELECT COUNT(*) FROM referrals WHERE referrer_id=? AND status='pending'", [$U['id']]);
$pointsBdt   = points_to_bdt((int) $U['points']);
$pendingOrders = (int) $g("SELECT COUNT(*) FROM orders WHERE user_id=? AND order_status='pending'", [$U['id']]);

$recent = $pdo->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 5');
$recent->execute([$U['id']]);
$recent = $recent->fetchAll();

/* Initials for the avatar */
$initials = '';
foreach (explode(' ', trim($U['name'])) as $w) {
    if ($w !== '' && mb_strlen($initials) < 2) {
        $initials .= mb_substr($w, 0, 1);
    }
}
$initials = mb_strtoupper($initials ?: 'U');

/* Hour-based greeting */
$h = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');

include __DIR__ . '/_layout_top.php';
?>
<div class="dash-greet reveal">
  <div class="ava"><?= e($initials) ?></div>
  <div class="who">
    <h2><?= e($greet) ?>, <?= e(strtok($U['name'], ' ')) ?>.</h2>
    <div class="sub">Member since <?= e(date('M Y', strtotime($U['created_at']))) ?>
      · Referral code <code style="color:var(--accent)"><?= e($U['referral_code']) ?></code></div>
  </div>
  <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/services.php">Buy a service →</a>
</div>

<div class="dash-tiles">
  <div class="dash-tile reveal">
    <div class="lbl">Wallet balance</div>
    <div class="val accent">৳<?= money($U['wallet_balance']) ?></div>
    <div class="delta">Use anywhere at checkout</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Reward points</div>
    <div class="val"><?= (int)$U['points'] ?></div>
    <div class="delta">≈ ৳<?= money($pointsBdt) ?> in credit</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Approved referrals</div>
    <div class="val"><?= $refCount ?></div>
    <div class="delta"><?= $pendingRef ?> pending</div>
  </div>
  <div class="dash-tile reveal">
    <div class="lbl">Total orders</div>
    <div class="val"><?= $totalOrders ?></div>
    <div class="delta"><?= $pendingOrders ?> in progress · ৳<?= money($totalSpent) ?> paid</div>
  </div>
</div>

<div class="grid grid-2 mt-3">
  <div class="wallet-card reveal">
    <div class="tag">// share & earn</div>
    <div class="bal" style="font-size:1.5rem;letter-spacing:.08em;margin-top:8px"><?= e($U['referral_code']) ?></div>
    <div class="copy-box mt-2">
      <input id="refLink" readonly value="<?= e(BASE_URL) ?>/register.php?ref=<?= e($U['referral_code']) ?>">
      <button class="btn btn-primary" data-copy="#refLink">Copy</button>
    </div>
    <p class="muted mt-2" style="font-size:.85rem">
      Earn <b style="color:var(--accent)"><?= e(setting('points_per_referral','10')) ?> points</b>
      per approved signup. Convert points to wallet credit anytime.
    </p>
  </div>

  <div class="card reveal">
    <div class="tag">// quick actions</div>
    <div class="dash-quick" style="grid-template-columns:1fr 1fr;margin-top:12px">
      <a href="<?= BASE_URL ?>/user/services.php"><span class="ic">🛒</span> Buy a service</a>
      <a href="<?= BASE_URL ?>/user/wallet.php"><span class="ic">💱</span> Convert points</a>
      <a href="<?= BASE_URL ?>/user/withdraw.php"><span class="ic">🏦</span> Withdraw</a>
      <a href="<?= BASE_URL ?>/user/referrals.php"><span class="ic">📈</span> Referral history</a>
      <a href="<?= BASE_URL ?>/user/orders.php"><span class="ic">📦</span> My orders</a>
      <a href="<?= BASE_URL ?>/user/profile.php"><span class="ic">⚙️</span> Profile</a>
    </div>
  </div>
</div>

<h3 class="mt-3 mb-2">Recent orders</h3>
<?php if (!$recent): ?>
  <div class="alert alert-info">No orders yet. <a href="<?= BASE_URL ?>/user/services.php">Browse services →</a></div>
<?php else: ?>
  <div class="table-wrap reveal"><table>
    <tr><th>Order</th><th>Service</th><th>Amount</th><th>Status</th><th>Payment</th><th>Date</th></tr>
    <?php foreach ($recent as $o): ?>
      <tr>
        <td class="mono"><?= e($o['order_no']) ?></td>
        <td><?= e($o['service_title']) ?></td>
        <td class="mono">৳<?= money($o['final_amount']) ?></td>
        <td><span class="badge b-<?= e($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
        <td><span class="badge b-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
        <td class="muted"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

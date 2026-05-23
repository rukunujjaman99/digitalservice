<?php
$pageTitle = 'Referrals';
$active = 'referrals.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

$st = db()->prepare(
    'SELECT r.*, u.name AS ref_name, u.email AS ref_email, u.created_at AS joined
     FROM referrals r JOIN users u ON u.id=r.referred_id
     WHERE r.referrer_id=? ORDER BY r.id DESC'
);
$st->execute([$U['id']]);
$rows = $st->fetchAll();

$approved = array_filter($rows, fn($r) => $r['status'] === 'approved');
$earned   = array_sum(array_column($approved, 'points_award'));
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-4 mb-2">
  <div class="stat"><div class="n"><?= count($rows) ?></div><div class="l">Total referred</div></div>
  <div class="stat"><div class="n"><?= count($approved) ?></div><div class="l">Approved</div></div>
  <div class="stat"><div class="n"><?= (int)$earned ?></div><div class="l">Points earned</div></div>
  <div class="stat"><div class="n">৳<?= money(points_to_bdt((int)$earned)) ?></div><div class="l">Value</div></div>
</div>

<div class="wallet-card mb-2">
  <div class="tag">// your referral link</div>
  <div class="copy-box">
    <input id="rl" readonly value="<?= e(BASE_URL) ?>/register.php?ref=<?= e($U['referral_code']) ?>">
    <button class="btn btn-primary" data-copy="#rl">Copy link</button>
  </div>
</div>

<?php if (!$rows): ?>
  <div class="alert alert-info">No referrals yet. Share your link to start earning.</div>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>User</th><th>Email</th><th>Joined</th><th>Points</th><th>Status</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['ref_name']) ?></td>
        <td class="muted"><?= e($r['ref_email']) ?></td>
        <td class="muted"><?= date('M j, Y', strtotime($r['joined'])) ?></td>
        <td class="mono">+<?= (int)$r['points_award'] ?></td>
        <td><span class="badge b-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

<?php
$pageTitle = 'Settings';
$active = 'settings.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

/* Editable settings with friendly labels & input types */
$schema = [
    'site_name'             => ['Site Name', 'text'],
    'currency'              => ['Currency Code', 'text'],
    'contact_email'         => ['Contact Email', 'email'],
    'contact_phone'         => ['Contact Phone', 'text'],
    'signup_bonus_points'   => ['Signup Bonus Points (0 = disabled)', 'number'],
    'points_per_referral'   => ['Points per Referral', 'number'],
    'points_value_units'    => ['Points Unit (e.g. 100)', 'number'],
    'points_value_bdt'      => ['Value of that Unit in BDT', 'number'],
    'min_withdraw'          => ['Minimum Withdraw (BDT)', 'number'],
    'referral_auto_approve' => ['Auto-approve Referrals (1=yes, 0=no)', 'number'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $upd = db()->prepare(
        'INSERT INTO settings (skey, svalue) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
    );
    foreach ($schema as $key => $_meta) {
        if (array_key_exists($key, $_POST)) {
            $val = trim((string) $_POST[$key]);
            $upd->execute([$key, $val]);
        }
    }
    flash('Settings saved.');
    redirect(BASE_URL . '/admin/settings.php');
}

$cur = [];
foreach (db()->query('SELECT skey, svalue FROM settings')->fetchAll() as $r) {
    $cur[$r['skey']] = $r['svalue'];
}

include __DIR__ . '/_layout_top.php';

/* Quick stat: how many users have ever received the signup bonus */
$bonus = (int) ($cur['signup_bonus_points'] ?? 0);
$bonusedUsers = (int) safe_scalar(
    "SELECT COUNT(*) FROM notifications WHERE message LIKE ?",
    ['%Welcome bonus%']
);
?>
<div class="grid grid-3 mb-3">
  <div class="stat">
    <div class="n"><?= $bonus ?: '0' ?></div>
    <div class="l">Signup bonus (points)</div>
  </div>
  <div class="stat">
    <div class="n"><?= $bonusedUsers ?></div>
    <div class="l">Users awarded bonus</div>
  </div>
  <div class="stat">
    <div class="n" style="font-size:1.1rem">
      <a href="<?= BASE_URL ?>/admin/users.php" style="color:var(--accent)">View users →</a>
    </div>
    <div class="l">Manage points per user</div>
  </div>
</div>

<div class="card" style="max-width:640px">
  <h3>System Configuration</h3>
  <p class="muted" style="margin-top:-6px">
    Referral conversion: <b><?= (int)($cur['points_value_units'] ?? 100) ?></b> points
    = ৳<b><?= e($cur['points_value_bdt'] ?? 20) ?></b>.
  </p>
  <form method="post">
    <?= csrf_field() ?>
    <?php foreach ($schema as $key => [$label, $type]): ?>
      <label><?= e($label) ?> <span class="muted mono" style="font-size:.75rem">(<?= e($key) ?>)</span></label>
      <input type="<?= e($type) ?>"
             <?= $type === 'number' ? 'step="any"' : '' ?>
             name="<?= e($key) ?>"
             value="<?= e($cur[$key] ?? '') ?>">
    <?php endforeach; ?>
    <button class="btn btn-primary" style="margin-top:16px">Save Settings</button>
  </form>
</div>

<div class="card" style="max-width:640px;margin-top:20px">
  <h3>Raw Settings Store</h3>
  <div class="table-wrap"><table>
    <tr><th>Key</th><th>Value</th></tr>
    <?php foreach ($cur as $k => $v): ?>
      <tr><td class="mono"><?= e($k) ?></td><td class="mono"><?= e($v) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

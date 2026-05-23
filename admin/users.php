<?php
$pageTitle = 'Users';
$active = 'users.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $uid = (int) ($_POST['uid'] ?? 0);
    $act = $_POST['act'] ?? '';
    if ($act === 'toggle') {
        $st = db()->prepare('SELECT status FROM users WHERE id=?');
        $st->execute([$uid]);
        $cur = $st->fetchColumn();
        $new = $cur === 'active' ? 'suspended' : 'active';
        db()->prepare('UPDATE users SET status=? WHERE id=?')->execute([$new, $uid]);
        flash("User #$uid set to $new.");
    } elseif ($act === 'addpoints') {
        $p = (int) ($_POST['points'] ?? 0);
        db()->prepare('UPDATE users SET points = points + ? WHERE id=?')->execute([$p, $uid]);
        notify($uid, "Admin adjusted your points by $p.");
        flash("Adjusted points for user #$uid by $p.");
    }
    redirect(BASE_URL . '/admin/users.php');
}

$q = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';

if ($q !== '') {
    $st = db()->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? OR referral_code LIKE ? ORDER BY id DESC");
    $st->execute(["%$q%", "%$q%", "%$q%"]);
} elseif ($filter === 'suspended') {
    $st = db()->query("SELECT * FROM users WHERE status='suspended' ORDER BY id DESC");
} elseif ($filter === 'high_points') {
    $st = db()->query("SELECT * FROM users WHERE points >= 100 ORDER BY points DESC");
} else {
    $st = db()->query('SELECT * FROM users ORDER BY id DESC');
}
$users = $st->fetchAll();

/* For each user, did they ever receive the signup bonus? */
$bonusedIds = [];
foreach (db()->query("SELECT DISTINCT user_id FROM notifications WHERE message LIKE '%Welcome bonus%'")->fetchAll() as $n) {
    $bonusedIds[(int)$n['user_id']] = true;
}

$signupBonus = (int) safe_scalar("SELECT svalue FROM settings WHERE skey='signup_bonus_points'");

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-3 mb-2">
  <div class="stat">
    <div class="n"><?= count($users) ?></div>
    <div class="l">Users shown</div>
  </div>
  <div class="stat">
    <div class="n"><?= $signupBonus ?: 'Off' ?></div>
    <div class="l">Current signup bonus</div>
  </div>
  <div class="stat">
    <div class="n"><?= count($bonusedIds) ?></div>
    <div class="l">Bonus recipients</div>
  </div>
</div>

<div class="flex gap mb-2" style="flex-wrap:wrap;align-items:center">
  <form method="get" class="flex gap" style="flex:1;min-width:280px">
    <input name="q" placeholder="Search name / email / referral code" value="<?= e($q) ?>" style="flex:1">
    <button class="btn btn-primary">Search</button>
  </form>
  <div class="flex gap">
    <a class="btn btn-ghost btn-sm <?= $filter==='' && $q==='' ? '' : 'btn-ghost' ?>" href="<?= BASE_URL ?>/admin/users.php">All</a>
    <a class="btn btn-ghost btn-sm" href="?filter=suspended">Suspended</a>
    <a class="btn btn-ghost btn-sm" href="?filter=high_points">100+ pts</a>
  </div>
</div>
<div class="table-wrap"><table>
  <tr><th>ID</th><th>Name</th><th>Email</th><th>Code</th><th>Points</th><th>Wallet</th><th>Status</th><th>Bonus</th><th>Actions</th></tr>
  <?php foreach ($users as $u): ?>
    <tr>
      <td class="mono"><?= (int)$u['id'] ?></td>
      <td><?= e($u['name']) ?></td>
      <td class="muted"><?= e($u['email']) ?></td>
      <td class="mono"><?= e($u['referral_code']) ?></td>
      <td class="mono"><?= (int)$u['points'] ?></td>
      <td class="mono">৳<?= money($u['wallet_balance']) ?></td>
      <td><span class="badge b-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
      <td><?= isset($bonusedIds[(int)$u['id']]) ? '<span title="Received signup bonus" style="font-size:1.1rem">🎁</span>' : '<span class="muted">—</span>' ?></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
          <input type="hidden" name="act" value="toggle">
          <button class="btn btn-ghost btn-sm"><?= $u['status']==='active'?'Suspend':'Activate' ?></button>
        </form>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
          <input type="hidden" name="act" value="addpoints">
          <input type="number" name="points" placeholder="±pts" style="width:80px;display:inline-block;padding:5px">
          <button class="btn btn-ghost btn-sm">Adjust</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

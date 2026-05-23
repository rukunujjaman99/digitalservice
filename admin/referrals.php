<?php
$pageTitle = 'Referrals';
$active = 'referrals.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $rid = (int) ($_POST['rid'] ?? 0);
    $act = $_POST['act'] ?? '';

    $st = db()->prepare('SELECT * FROM referrals WHERE id=?');
    $st->execute([$rid]);
    $ref = $st->fetch();

    if ($ref && $ref['status'] === 'pending') {
        if ($act === 'approve') {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE referrals SET status='approved' WHERE id=?")
                    ->execute([$rid]);
                $pdo->prepare('UPDATE users SET points = points + ? WHERE id=?')
                    ->execute([(int) $ref['points_award'], (int) $ref['referrer_id']]);
                $pdo->commit();
                notify((int) $ref['referrer_id'],
                    "Your referral was approved — you earned {$ref['points_award']} points!");
                flash("Referral #$rid approved; {$ref['points_award']} points credited.");
            } catch (Throwable $ex) {
                $pdo->rollBack();
                flash('Could not approve referral: ' . $ex->getMessage(), 'error');
            }
        } elseif ($act === 'reject') {
            db()->prepare("UPDATE referrals SET status='rejected' WHERE id=?")
                ->execute([$rid]);
            notify((int) $ref['referrer_id'], 'A pending referral was rejected by admin.');
            flash("Referral #$rid rejected.");
        }
    }
    redirect(BASE_URL . '/admin/referrals.php');
}

$status = $_GET['status'] ?? '';
$sql = "SELECT r.*, ru.name ref_name, ru.email ref_email,
               nu.name new_name, nu.email new_email, nu.signup_ip
          FROM referrals r
          JOIN users ru ON ru.id = r.referrer_id
          JOIN users nu ON nu.id = r.referred_id";
$params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $sql .= ' WHERE r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.id DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$stats = db()->query(
    "SELECT
       SUM(status='pending')  pend,
       SUM(status='approved') appr,
       SUM(status='rejected') rej,
       COUNT(*) total
     FROM referrals"
)->fetch();

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-4 mb-2">
  <div class="stat"><div class="n"><?= (int)$stats['total'] ?></div><div class="l">Total</div></div>
  <div class="stat"><div class="n"><?= (int)$stats['pend'] ?></div><div class="l">Pending</div></div>
  <div class="stat"><div class="n"><?= (int)$stats['appr'] ?></div><div class="l">Approved</div></div>
  <div class="stat"><div class="n"><?= (int)$stats['rej'] ?></div><div class="l">Rejected</div></div>
</div>

<div class="flex gap mb-2">
  <a class="btn btn-ghost btn-sm" href="?">All</a>
  <a class="btn btn-ghost btn-sm" href="?status=pending">Pending</a>
  <a class="btn btn-ghost btn-sm" href="?status=approved">Approved</a>
  <a class="btn btn-ghost btn-sm" href="?status=rejected">Rejected</a>
</div>

<div class="table-wrap"><table>
  <tr><th>ID</th><th>Referrer</th><th>New User</th><th>Same IP?</th>
      <th>Points</th><th>Status</th><th>Date</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
    <?php
      $st2 = db()->prepare('SELECT signup_ip FROM users WHERE id=?');
      $st2->execute([(int)$r['referrer_id']]);
      $refIp = (string) $st2->fetchColumn();
      $sameIp = $refIp !== '' && $refIp === $r['signup_ip'];
    ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td><?= e($r['ref_name']) ?><br><span class="muted" style="font-size:.8rem"><?= e($r['ref_email']) ?></span></td>
      <td><?= e($r['new_name']) ?><br><span class="muted" style="font-size:.8rem"><?= e($r['new_email']) ?></span></td>
      <td><?= $sameIp ? '<span class="badge b-failed">YES</span>' : '<span class="muted">no</span>' ?></td>
      <td class="mono"><?= (int)$r['points_award'] ?></td>
      <td><span class="badge b-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td class="muted mono" style="font-size:.8rem"><?= e($r['created_at']) ?></td>
      <td>
        <?php if ($r['status'] === 'pending'): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="rid" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="act" value="approve">
            <button class="btn btn-primary btn-sm">Approve</button>
          </form>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="rid" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="act" value="reject">
            <button class="btn btn-ghost btn-sm">Reject</button>
          </form>
        <?php else: ?>
          <span class="muted">—</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">No referrals found.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

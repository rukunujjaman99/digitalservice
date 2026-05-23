<?php
$pageTitle = 'Withdrawals';
$active = 'withdrawals.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $wid  = (int) ($_POST['wid'] ?? 0);
    $act  = $_POST['act'] ?? '';
    $note = trim($_POST['admin_note'] ?? '');

    $st = db()->prepare('SELECT * FROM withdrawals WHERE id=?');
    $st->execute([$wid]);
    $w = $st->fetch();

    if ($w && $w['status'] === 'pending') {
        if ($act === 'approve') {
            db()->prepare(
                "UPDATE withdrawals SET status='approved', admin_note=? WHERE id=?"
            )->execute([$note ?: 'Approved & paid out', $wid]);
            notify((int) $w['user_id'],
                'Your withdrawal of ৳' . money($w['amount']) .
                ' was approved and processed.');
            flash("Withdrawal #$wid approved.");
        } elseif ($act === 'reject') {
            // Funds were held (debited) at request time -> credit them back.
            try {
                wallet_tx((int) $w['user_id'], 'credit', (float) $w['amount'],
                    "Withdrawal #$wid rejected — funds returned");
                db()->prepare(
                    "UPDATE withdrawals SET status='rejected', admin_note=? WHERE id=?"
                )->execute([$note ?: 'Rejected by admin', $wid]);
                notify((int) $w['user_id'],
                    'Your withdrawal of ৳' . money($w['amount']) .
                    ' was rejected. Funds returned to your wallet.');
                flash("Withdrawal #$wid rejected; ৳" . money($w['amount']) . ' returned.');
            } catch (Throwable $ex) {
                flash('Reject failed: ' . $ex->getMessage(), 'error');
            }
        }
    }
    redirect(BASE_URL . '/admin/withdrawals.php');
}

$status = $_GET['status'] ?? '';
$sql = "SELECT wd.*, u.name, u.email, u.wallet_balance
          FROM withdrawals wd
          JOIN users u ON u.id = wd.user_id";
$params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $sql .= ' WHERE wd.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY wd.id DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$stats = db()->query(
    "SELECT
       SUM(status='pending')  pend,
       COALESCE(SUM(CASE WHEN status='approved' THEN amount END),0) paid,
       COUNT(*) n
     FROM withdrawals"
)->fetch();
$minw = (float) setting('min_withdraw', 500);

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-4 mb-2">
  <div class="stat"><div class="n"><?= (int)$stats['n'] ?></div><div class="l">Requests</div></div>
  <div class="stat"><div class="n"><?= (int)$stats['pend'] ?></div><div class="l">Pending</div></div>
  <div class="stat"><div class="n">৳<?= money($stats['paid']) ?></div><div class="l">Total Paid Out</div></div>
  <div class="stat"><div class="n">৳<?= money($minw) ?></div><div class="l">Min Withdraw</div></div>
</div>

<div class="flex gap mb-2">
  <a class="btn btn-ghost btn-sm" href="?">All</a>
  <a class="btn btn-ghost btn-sm" href="?status=pending">Pending</a>
  <a class="btn btn-ghost btn-sm" href="?status=approved">Approved</a>
  <a class="btn btn-ghost btn-sm" href="?status=rejected">Rejected</a>
</div>

<div class="table-wrap"><table>
  <tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Account</th>
      <th>Wallet Bal</th><th>Status</th><th>Note</th><th>Actions</th></tr>
  <?php foreach ($rows as $w): ?>
    <tr>
      <td class="mono"><?= (int)$w['id'] ?><br>
        <span class="muted" style="font-size:.75rem"><?= e($w['created_at']) ?></span></td>
      <td><?= e($w['name']) ?><br>
        <span class="muted" style="font-size:.8rem"><?= e($w['email']) ?></span></td>
      <td class="mono">৳<?= money($w['amount']) ?></td>
      <td><span class="pill"><?= e($w['method']) ?></span></td>
      <td class="mono" style="font-size:.85rem"><?= e($w['account_info']) ?></td>
      <td class="mono">৳<?= money($w['wallet_balance']) ?></td>
      <td><span class="badge b-<?= e($w['status']) ?>"><?= e($w['status']) ?></span></td>
      <td class="muted" style="font-size:.8rem"><?= e($w['admin_note'] ?? '—') ?></td>
      <td>
        <?php if ($w['status'] === 'pending'): ?>
          <form method="post" style="margin-bottom:6px">
            <?= csrf_field() ?>
            <input type="hidden" name="wid" value="<?= (int)$w['id'] ?>">
            <input name="admin_note" placeholder="note (optional)" style="width:140px;padding:5px;font-size:.8rem">
            <button name="act" value="approve" class="btn btn-primary btn-sm">Approve</button>
            <button name="act" value="reject" class="btn btn-ghost btn-sm"
              onclick="return confirm('Reject & return funds to wallet?')">Reject</button>
          </form>
        <?php else: ?>
          <span class="muted">—</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="9" class="muted" style="text-align:center;padding:20px">No withdrawal requests.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

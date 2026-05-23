<?php
$pageTitle = 'Withdraw';
$active = 'withdraw.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();
$min = (float) setting('min_withdraw', 500);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $U = current_user();
    $amt = (float) ($_POST['amount'] ?? 0);
    $method = trim($_POST['method'] ?? '');
    $acc = trim($_POST['account'] ?? '');

    if ($amt < $min) {
        flash("Minimum withdrawal is ৳" . money($min) . '.', 'error');
    } elseif ($amt > (float) $U['wallet_balance']) {
        flash('Amount exceeds wallet balance.', 'error');
    } elseif ($method === '' || $acc === '') {
        flash('Provide payment method and account info.', 'error');
    } else {
        $pdo = db();
        try {
            // hold the funds immediately
            wallet_tx((int) $U['id'], 'debit', $amt, "Withdraw request ($method)");
            $pdo->prepare('INSERT INTO withdrawals (user_id,amount,method,account_info)
                           VALUES (?,?,?,?)')
                ->execute([$U['id'], $amt, $method, $acc]);
            notify((int) $U['id'], "Withdraw request of ৳" . money($amt) . " submitted.");
            flash('Withdrawal request submitted. Funds are on hold pending approval.');
        } catch (Throwable $ex) {
            flash('Request failed: ' . $ex->getMessage(), 'error');
        }
    }
    redirect(BASE_URL . '/user/withdraw.php');
}

$U = current_user();
$st = db()->prepare('SELECT * FROM withdrawals WHERE user_id=? ORDER BY id DESC');
$st->execute([$U['id']]);
$hist = $st->fetchAll();
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2" style="align-items:start">
  <div class="wallet-card">
    <div class="tag">// withdrawable</div>
    <div class="bal">৳<?= money($U['wallet_balance']) ?></div>
    <div class="muted">Minimum withdrawal: ৳<?= money($min) ?></div>
  </div>
  <div class="card">
    <span class="tag">// request withdrawal</span>
    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <label>Amount (৳)</label>
      <input type="number" name="amount" min="<?= $min ?>" step="0.01" required>
      <label>Method</label>
      <select name="method">
        <option>bKash</option><option>Nagad</option><option>Rocket</option><option>Bank Transfer</option>
      </select>
      <label>Account number / details</label>
      <input name="account" required placeholder="01XXXXXXXXX or bank account">
      <button class="btn btn-primary btn-block mt-3">Submit request</button>
    </form>
  </div>
</div>

<h3 class="mt-3 mb-2">Withdrawal history</h3>
<?php if (!$hist): ?>
  <div class="alert alert-info">No withdrawal requests yet.</div>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Date</th><th>Amount</th><th>Method</th><th>Account</th><th>Status</th><th>Note</th></tr>
    <?php foreach ($hist as $w): ?>
      <tr>
        <td class="muted"><?= date('M j, Y', strtotime($w['created_at'])) ?></td>
        <td class="mono">৳<?= money($w['amount']) ?></td>
        <td><?= e($w['method']) ?></td>
        <td class="muted"><?= e($w['account_info']) ?></td>
        <td><span class="badge b-<?= e($w['status']) ?>"><?= e($w['status']) ?></span></td>
        <td class="muted"><?= e($w['admin_note'] ?? '—') ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

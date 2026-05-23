<?php
$pageTitle = 'Wallet';
$active = 'wallet.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pts = max(0, (int) ($_POST['points'] ?? 0));
    $unit = (int) setting('points_value_units', 100);
    $U = current_user(); // refresh

    if ($pts < $unit) {
        flash("Minimum $unit points required to convert.", 'error');
    } elseif ($pts > (int) $U['points']) {
        flash('You do not have that many points.', 'error');
    } else {
        // Convert in whole-unit blocks only
        $blocks = intdiv($pts, $unit);
        $usePts = $blocks * $unit;
        $credit = points_to_bdt($usePts);
        try {
            db()->prepare('UPDATE users SET points = points - ? WHERE id=?')
                ->execute([$usePts, $U['id']]);
            wallet_tx((int) $U['id'], 'credit', $credit, "Converted $usePts points");
            notify((int) $U['id'], "Converted $usePts points to ৳" . money($credit) . " wallet credit.");
            flash("Converted $usePts points into ৳" . money($credit) . ' wallet credit.');
        } catch (Throwable $ex) {
            flash('Conversion failed: ' . $ex->getMessage(), 'error');
        }
    }
    redirect(BASE_URL . '/user/wallet.php');
}

$U = current_user();
$tx = db()->prepare('SELECT * FROM wallet_transactions WHERE user_id=? ORDER BY id DESC LIMIT 50');
$tx->execute([$U['id']]);
$tx = $tx->fetchAll();

$unit  = (int) setting('points_value_units', 100);
$bdt   = (float) setting('points_value_bdt', 20);
$nextGoal = $unit * (intdiv((int)$U['points'], $unit) + 1);
$progress = $nextGoal > 0 ? min(100, ((int)$U['points'] % $unit) / $unit * 100) : 0;
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2">
  <div class="wallet-card">
    <div class="tag">// available balance</div>
    <div class="bal">৳<?= money($U['wallet_balance']) ?></div>
    <div class="muted"><?= (int)$U['points'] ?> points · rate <?= $unit ?> pts = ৳<?= money($bdt) ?></div>
    <div class="progress"><i style="width:<?= $progress ?>%"></i></div>
    <div class="muted mt-1" style="font-size:.8rem"><?= (int)$U['points'] % $unit ?>/<?= $unit ?> to next ৳<?= money($bdt) ?> block</div>
  </div>
  <div class="card">
    <div class="tag">// convert points → wallet</div>
    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <label>Points to convert (multiples of <?= $unit ?>)</label>
      <input type="number" name="points" min="<?= $unit ?>" step="<?= $unit ?>" value="<?= (int)$U['points'] >= $unit ? $unit : 0 ?>">
      <button class="btn btn-primary btn-block mt-3">Convert now</button>
    </form>
    <p class="muted mt-2">Only whole blocks of <?= $unit ?> points are converted; remainder stays as points.</p>
  </div>
</div>

<h3 class="mt-3 mb-2">Transaction history</h3>
<?php if (!$tx): ?>
  <div class="alert alert-info">No wallet transactions yet.</div>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance After</th><th>Reason</th></tr>
    <?php foreach ($tx as $t): ?>
      <tr>
        <td class="muted"><?= date('M j, Y H:i', strtotime($t['created_at'])) ?></td>
        <td><span class="badge <?= $t['type']==='credit'?'b-completed':'b-failed' ?>"><?= e($t['type']) ?></span></td>
        <td class="mono"><?= $t['type']==='credit'?'+':'−' ?>৳<?= money($t['amount']) ?></td>
        <td class="mono">৳<?= money($t['balance_after']) ?></td>
        <td class="muted"><?= e($t['reason']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

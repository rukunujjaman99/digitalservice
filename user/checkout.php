<?php
$pageTitle = 'Checkout';
$active = 'services.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

$sid = (int) ($_GET['service'] ?? $_POST['service'] ?? 0);
$st = db()->prepare("SELECT * FROM services WHERE id=? AND status='active'");
$st->execute([$sid]);
$svc = $st->fetch();
if (!$svc) {
    flash('Service not available.', 'error');
    redirect(BASE_URL . '/user/services.php');
}

$U      = current_user();
$base   = (float) $svc['price'] - (float) $svc['discount'];
$unit   = (int) setting('points_value_units', 100);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $usePoints = max(0, (int) ($_POST['use_points'] ?? 0));
    $useWallet = !empty($_POST['use_wallet']);
    $gateway   = $_POST['gateway'] ?? 'sslcommerz';

    // ---- points discount (whole blocks, capped at base) ----
    $usePoints = min($usePoints, (int) $U['points']);
    $blocks    = intdiv($usePoints, $unit);
    $usePoints = $blocks * $unit;
    $ptsDiscount = points_to_bdt($usePoints);
    if ($ptsDiscount > $base) {
        // don't let discount exceed price; recompute usable points
        $maxBlocks   = (int) floor($base / max(points_to_bdt($unit), 0.01));
        $usePoints   = $maxBlocks * $unit;
        $ptsDiscount = points_to_bdt($usePoints);
    }

    $afterPoints = max(0, $base - $ptsDiscount);

    // ---- wallet ----
    $walletUsed = 0.0;
    if ($useWallet) {
        $walletUsed = min((float) $U['wallet_balance'], $afterPoints);
    }
    $finalAmount = round($afterPoints - $walletUsed, 2);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $orderNo = gen_order_no();
        $pdo->prepare(
            'INSERT INTO orders
             (order_no,user_id,service_id,service_title,base_price,points_used,
              wallet_used,discount,final_amount,order_status,payment_status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $orderNo, $U['id'], $svc['id'], $svc['title'], $base,
            $usePoints, $walletUsed, $ptsDiscount, $finalAmount,
            'pending', 'pending',
        ]);
        $orderId = (int) $pdo->lastInsertId();

        // deduct points
        if ($usePoints > 0) {
            $pdo->prepare('UPDATE users SET points = points - ? WHERE id=?')
                ->execute([$usePoints, $U['id']]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        flash('Could not create order: ' . $ex->getMessage(), 'error');
        redirect(BASE_URL . '/user/checkout.php?service=' . $sid);
    }

    // deduct wallet (own transaction w/ ledger)
    if ($walletUsed > 0) {
        try {
            wallet_tx((int) $U['id'], 'debit', $walletUsed, "Order $orderNo payment");
        } catch (Throwable $ex) {
            flash('Wallet debit failed: ' . $ex->getMessage(), 'error');
        }
    }

    if ($finalAmount <= 0) {
        // Fully covered by points + wallet -> mark paid
        db()->prepare("UPDATE orders SET payment_status='paid', order_status='processing' WHERE id=?")
            ->execute([$orderId]);
        db()->prepare('INSERT INTO payments (order_id,user_id,gateway,txn_id,amount,status)
                       VALUES (?,?,?,?,?,?)')
            ->execute([$orderId, $U['id'], 'wallet/points', 'WALLET-' . $orderNo, 0, 'success']);
        notify((int) $U['id'], "Order $orderNo placed and fully paid with wallet/points.");
        flash('Order placed — fully covered by wallet/points!');
        redirect(BASE_URL . '/user/orders.php');
    }

    // Otherwise go to (simulated) gateway
    redirect(BASE_URL . '/user/payment.php?order=' . $orderId . '&gw=' . urlencode($gateway));
}

$maxPoints = (int) $U['points'] - ((int) $U['points'] % $unit);
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2" style="align-items:start">
  <div class="card">
    <span class="tag">// order summary</span>
    <h3 class="mt-1"><?= e($svc['title']) ?></h3>
    <p class="muted"><?= e(mb_strimwidth($svc['description'] ?? '',0,140,'…')) ?></p>
    <table style="margin-top:14px">
      <tr><td class="muted">Base price</td><td class="right mono">৳<?= money($svc['price']) ?></td></tr>
      <?php if ($svc['discount']>0): ?>
      <tr><td class="muted">Service discount</td><td class="right mono">−৳<?= money($svc['discount']) ?></td></tr>
      <?php endif; ?>
      <tr><td><b>Subtotal</b></td><td class="right mono" style="color:var(--accent)"><b>৳<?= money($base) ?></b></td></tr>
    </table>
  </div>

  <div class="card">
    <span class="tag">// apply credits &amp; pay</span>
    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <input type="hidden" name="service" value="<?= (int)$svc['id'] ?>">

      <label>Use points (you have <?= (int)$U['points'] ?>, usable <?= $maxPoints ?>)</label>
      <input type="number" name="use_points" min="0" step="<?= $unit ?>" max="<?= $maxPoints ?>"
             value="0">
      <p class="muted" style="font-size:.8rem"><?= $unit ?> pts = ৳<?= money(points_to_bdt($unit)) ?> discount</p>

      <label style="text-transform:none;font-family:var(--sans);margin-top:18px">
        <input type="checkbox" name="use_wallet" value="1" style="width:auto;margin-right:8px">
        Use wallet balance (৳<?= money($U['wallet_balance']) ?>)
      </label>

      <label>Payment method (for remaining balance)</label>
      <select name="gateway">
        <option value="sslcommerz">SSLCommerz</option>
        <option value="bkash">bKash</option>
        <option value="nagad">Nagad</option>
        <option value="rocket">Rocket</option>
        <option value="stripe">Stripe</option>
        <option value="paypal">PayPal</option>
      </select>

      <button class="btn btn-primary btn-block mt-3">Place order →</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

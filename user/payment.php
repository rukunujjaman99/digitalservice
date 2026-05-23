<?php
$pageTitle = 'Payment';
$active = 'orders.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

$oid = (int) ($_GET['order'] ?? $_POST['order'] ?? 0);
$gw  = preg_replace('/[^a-z]/', '', strtolower($_GET['gw'] ?? $_POST['gw'] ?? 'sslcommerz'));

$st = db()->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
$st->execute([$oid, $U['id']]);
$o = $st->fetch();
if (!$o || $o['payment_status'] === 'paid') {
    flash('Order not payable.', 'error');
    redirect(BASE_URL . '/user/orders.php');
}

/* ------------------------------------------------------------------
 * REAL GATEWAY INTEGRATION HOOK
 * ------------------------------------------------------------------
 * Replace this simulated block with the SDK/redirect for each gateway:
 *
 *   sslcommerz : POST to https://sandbox.sslcommerz.com/gwprocess/v4/api.php
 *   bkash      : Tokenized checkout — /tokenized/checkout/create
 *   nagad      : Nagad merchant initialize + checkout-complete
 *   stripe     : \Stripe\Checkout\Session::create([...])
 *   paypal     : Orders v2 create + capture
 *
 * On the gateway's success callback, verify the txn server-side, then run
 * the same "mark paid" logic below (mark_paid()).
 * ------------------------------------------------------------------ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $result = $_POST['result'] ?? 'success';
    $pdo = db();

    if ($result === 'success') {
        $txn = strtoupper($gw) . '-' . bin2hex(random_bytes(5));
        $pdo->prepare('INSERT INTO payments (order_id,user_id,gateway,txn_id,amount,status)
                       VALUES (?,?,?,?,?,?)')
            ->execute([$o['id'], $U['id'], $gw, $txn, $o['final_amount'], 'success']);
        $pdo->prepare("UPDATE orders SET payment_status='paid', order_status='processing' WHERE id=?")
            ->execute([$o['id']]);
        notify((int) $U['id'], "Payment received for order {$o['order_no']} (৳" . money($o['final_amount']) . ").");
        flash('Payment successful! Order is now processing.');
        redirect(BASE_URL . '/user/orders.php');
    } else {
        $pdo->prepare('INSERT INTO payments (order_id,user_id,gateway,txn_id,amount,status)
                       VALUES (?,?,?,?,?,?)')
            ->execute([$o['id'], $U['id'], $gw, null, $o['final_amount'], 'failed']);
        $pdo->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")
            ->execute([$o['id']]);
        flash('Payment failed or cancelled.', 'error');
        redirect(BASE_URL . '/user/orders.php');
    }
}
include __DIR__ . '/_layout_top.php';
?>
<div class="form-wrap" style="margin:20px auto">
  <span class="tag">// <?= e($gw) ?> · sandbox</span>
  <h2 class="mt-1">Complete payment</h2>
  <div class="alert alert-warn">Simulated gateway. Wire real <?= e(strtoupper($gw)) ?> credentials in <span class="mono">user/payment.php</span>.</div>
  <table>
    <tr><td class="muted">Order</td><td class="right mono"><?= e($o['order_no']) ?></td></tr>
    <tr><td class="muted">Service</td><td class="right"><?= e($o['service_title']) ?></td></tr>
    <tr><td><b>Amount due</b></td><td class="right mono" style="color:var(--accent)"><b>৳<?= money($o['final_amount']) ?></b></td></tr>
  </table>
  <form method="post" class="mt-3">
    <?= csrf_field() ?>
    <input type="hidden" name="order" value="<?= (int)$o['id'] ?>">
    <input type="hidden" name="gw" value="<?= e($gw) ?>">
    <button name="result" value="success" class="btn btn-primary btn-block">Pay ৳<?= money($o['final_amount']) ?> (simulate success)</button>
    <button name="result" value="fail" class="btn btn-danger btn-block mt-2">Simulate failure</button>
  </form>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

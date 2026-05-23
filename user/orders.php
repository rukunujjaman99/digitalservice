<?php
$pageTitle = 'My Orders';
$active = 'orders.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['act'] ?? '') === 'cancel') {
        $oid = (int) ($_POST['order'] ?? 0);
        $st = db()->prepare("SELECT * FROM orders WHERE id=? AND user_id=? AND order_status='pending'");
        $st->execute([$oid, $U['id']]);
        $o = $st->fetch();
        if ($o) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE orders SET order_status='cancelled' WHERE id=?")->execute([$oid]);
                // refund points + wallet used
                if ((int) $o['points_used'] > 0) {
                    $pdo->prepare('UPDATE users SET points = points + ? WHERE id=?')
                        ->execute([(int)$o['points_used'], $U['id']]);
                }
                $pdo->commit();
                if ((float) $o['wallet_used'] > 0) {
                    wallet_tx((int) $U['id'], 'credit', (float) $o['wallet_used'], "Refund for cancelled {$o['order_no']}");
                }
                flash('Order cancelled and credits refunded.');
            } catch (Throwable $ex) {
                $pdo->rollBack();
                flash('Cancel failed: ' . $ex->getMessage(), 'error');
            }
        } else {
            flash('Only pending orders can be cancelled.', 'error');
        }
        redirect(BASE_URL . '/user/orders.php');
    }
}

$st = db()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC');
$st->execute([$U['id']]);
$orders = $st->fetchAll();
include __DIR__ . '/_layout_top.php';
?>
<?php if (!$orders): ?>
  <div class="alert alert-info">You have no orders yet. <a href="<?= BASE_URL ?>/user/services.php">Browse services →</a></div>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Order</th><th>Service</th><th>Base</th><th>Pts</th><th>Wallet</th><th>Paid</th><th>Status</th><th>Payment</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td class="mono"><?= e($o['order_no']) ?></td>
        <td><?= e($o['service_title']) ?></td>
        <td class="mono">৳<?= money($o['base_price']) ?></td>
        <td class="mono"><?= (int)$o['points_used'] ?></td>
        <td class="mono">৳<?= money($o['wallet_used']) ?></td>
        <td class="mono" style="color:var(--accent)">৳<?= money($o['final_amount']) ?></td>
        <td><span class="badge b-<?= e($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
        <td><span class="badge b-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
        <td>
          <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/user/invoice.php?order=<?= (int)$o['id'] ?>">Invoice</a>
          <?php if ($o['order_status'] === 'pending'): ?>
            <form method="post" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="act" value="cancel">
              <input type="hidden" name="order" value="<?= (int)$o['id'] ?>">
              <button class="btn btn-danger btn-sm" onclick="return confirm('Cancel this order?')">Cancel</button>
            </form>
          <?php endif; ?>
          <?php if (in_array($o['payment_status'], ['pending','unpaid','failed'], true) && $o['order_status'] !== 'cancelled'): ?>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/payment.php?order=<?= (int)$o['id'] ?>&gw=sslcommerz">Pay now</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

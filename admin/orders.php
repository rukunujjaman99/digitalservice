<?php
$pageTitle = 'Orders';
$active = 'orders.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $oid = (int) ($_POST['oid'] ?? 0);
    $act = $_POST['act'] ?? '';

    $st = db()->prepare('SELECT * FROM orders WHERE id=?');
    $st->execute([$oid]);
    $o = $st->fetch();

    if ($o) {
        if ($act === 'status') {
            $ns = $_POST['order_status'] ?? '';
            $allowed = ['pending', 'processing', 'completed', 'cancelled', 'refunded'];
            if (in_array($ns, $allowed, true)) {
                db()->prepare('UPDATE orders SET order_status=? WHERE id=?')
                    ->execute([$ns, $oid]);
                notify((int) $o['user_id'],
                    "Order {$o['order_no']} status updated to: $ns");
                flash("Order {$o['order_no']} → $ns.");
            }
        } elseif ($act === 'verify_pay') {
            db()->prepare("UPDATE orders SET payment_status='paid' WHERE id=?")
                ->execute([$oid]);
            db()->prepare(
                "UPDATE payments SET status='success'
                  WHERE order_id=? AND status='initiated'"
            )->execute([$oid]);
            notify((int) $o['user_id'],
                "Payment for order {$o['order_no']} has been verified.");
            flash("Payment verified for {$o['order_no']}.");
        } elseif ($act === 'refund') {
            if ($o['payment_status'] !== 'refunded' && $o['order_status'] !== 'refunded') {
                $refund = (float) $o['wallet_used'] + (float) $o['final_amount'];
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $pdo->prepare(
                        "UPDATE orders
                            SET order_status='refunded', payment_status='refunded'
                          WHERE id=?"
                    )->execute([$oid]);
                    // return points used
                    if ((int) $o['points_used'] > 0) {
                        $pdo->prepare('UPDATE users SET points = points + ? WHERE id=?')
                            ->execute([(int) $o['points_used'], (int) $o['user_id']]);
                    }
                    $pdo->prepare(
                        "UPDATE payments SET status='refunded'
                          WHERE order_id=?"
                    )->execute([$oid]);
                    $pdo->commit();
                    // credit wallet (its own transaction in helper)
                    if ($refund > 0) {
                        wallet_tx((int) $o['user_id'], 'credit', $refund,
                            "Refund for order {$o['order_no']}");
                    }
                    notify((int) $o['user_id'],
                        "Order {$o['order_no']} refunded. ৳" . money($refund) .
                        ' returned to wallet' .
                        ((int) $o['points_used'] > 0
                            ? " plus {$o['points_used']} points." : '.'));
                    flash("Refunded {$o['order_no']} (৳" . money($refund) . ').');
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    flash('Refund failed: ' . $ex->getMessage(), 'error');
                }
            } else {
                flash('Order already refunded.', 'error');
            }
        }
    }
    redirect(BASE_URL . '/admin/orders.php' .
        (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$q  = trim($_GET['q'] ?? '');
$os = $_GET['os'] ?? '';
$ps = $_GET['ps'] ?? '';

$sql = "SELECT o.*, u.name, u.email
          FROM orders o JOIN users u ON u.id = o.user_id";
$cond = [];
$params = [];
if ($q !== '') {
    $cond[] = '(o.order_no LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR o.service_title LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if (in_array($os, ['pending', 'processing', 'completed', 'cancelled', 'refunded'], true)) {
    $cond[] = 'o.order_status = ?';
    $params[] = $os;
}
if (in_array($ps, ['unpaid', 'paid', 'failed', 'refunded'], true)) {
    $cond[] = 'o.payment_status = ?';
    $params[] = $ps;
}
if ($cond) {
    $sql .= ' WHERE ' . implode(' AND ', $cond);
}
$sql .= ' ORDER BY o.id DESC LIMIT 500';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$sum = db()->query(
    "SELECT COUNT(*) n,
            COALESCE(SUM(CASE WHEN payment_status='paid' THEN final_amount END),0) rev,
            SUM(order_status='pending') pend
       FROM orders"
)->fetch();

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-3 mb-2">
  <div class="stat"><div class="n"><?= (int)$sum['n'] ?></div><div class="l">Total Orders</div></div>
  <div class="stat"><div class="n">৳<?= money($sum['rev']) ?></div><div class="l">Paid Revenue</div></div>
  <div class="stat"><div class="n"><?= (int)$sum['pend'] ?></div><div class="l">Pending</div></div>
</div>

<form method="get" class="flex gap mb-2" style="flex-wrap:wrap;max-width:760px">
  <input name="q" placeholder="Order no / user / service" value="<?= e($q) ?>">
  <select name="os">
    <option value="">Any status</option>
    <?php foreach (['pending','processing','completed','cancelled','refunded'] as $s): ?>
      <option value="<?= $s ?>" <?= $os===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="ps">
    <option value="">Any payment</option>
    <?php foreach (['unpaid','paid','failed','refunded'] as $s): ?>
      <option value="<?= $s ?>" <?= $ps===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary">Filter</button>
</form>

<div class="table-wrap"><table>
  <tr><th>Order</th><th>User</th><th>Service</th><th>Final</th>
      <th>Pts/Wallet</th><th>Status</th><th>Payment</th><th>Actions</th></tr>
  <?php foreach ($rows as $o): ?>
    <tr>
      <td class="mono"><?= e($o['order_no']) ?><br>
        <span class="muted" style="font-size:.75rem"><?= e($o['created_at']) ?></span></td>
      <td><?= e($o['name']) ?><br>
        <span class="muted" style="font-size:.8rem"><?= e($o['email']) ?></span></td>
      <td><?= e($o['service_title']) ?><br>
        <span class="muted" style="font-size:.8rem">base ৳<?= money($o['base_price']) ?></span></td>
      <td class="mono">৳<?= money($o['final_amount']) ?></td>
      <td class="mono" style="font-size:.8rem">
        <?= (int)$o['points_used'] ?> pts<br>৳<?= money($o['wallet_used']) ?></td>
      <td><span class="badge b-<?= e($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
      <td><span class="badge b-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="oid" value="<?= (int)$o['id'] ?>">
          <input type="hidden" name="act" value="status">
          <select name="order_status" onchange="this.form.submit()" style="width:120px;padding:5px">
            <?php foreach (['pending','processing','completed','cancelled','refunded'] as $s): ?>
              <option value="<?= $s ?>" <?= $o['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php if ($o['payment_status'] !== 'paid' && $o['payment_status'] !== 'refunded'): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="oid" value="<?= (int)$o['id'] ?>">
            <input type="hidden" name="act" value="verify_pay">
            <button class="btn btn-primary btn-sm">Verify Pay</button>
          </form>
        <?php endif; ?>
        <?php if ($o['order_status'] !== 'refunded'): ?>
          <form method="post" onsubmit="return confirm('Refund this order? Points & wallet will be returned.')" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="oid" value="<?= (int)$o['id'] ?>">
            <input type="hidden" name="act" value="refund">
            <button class="btn btn-ghost btn-sm">Refund</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">No orders found.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

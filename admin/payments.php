<?php
$pageTitle = 'Payments';
$active = 'payments.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

$q = trim($_GET['q'] ?? '');
$gw = $_GET['gw'] ?? '';
$stt = $_GET['st'] ?? '';

$sql = "SELECT p.*, o.order_no, u.name, u.email
          FROM payments p
          JOIN orders o ON o.id = p.order_id
          JOIN users  u ON u.id = p.user_id";
$cond = [];
$params = [];
if ($q !== '') {
    $cond[] = '(p.txn_id LIKE ? OR o.order_no LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($gw !== '') {
    $cond[] = 'p.gateway = ?';
    $params[] = $gw;
}
if (in_array($stt, ['initiated', 'success', 'failed', 'refunded'], true)) {
    $cond[] = 'p.status = ?';
    $params[] = $stt;
}
if ($cond) {
    $sql .= ' WHERE ' . implode(' AND ', $cond);
}
$sql .= ' ORDER BY p.id DESC LIMIT 500';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$tot = db()->query(
    "SELECT COUNT(*) n,
            COALESCE(SUM(CASE WHEN status='success' THEN amount END),0) ok
       FROM payments"
)->fetch();
$gateways = db()->query('SELECT DISTINCT gateway FROM payments ORDER BY gateway')
    ->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2 mb-2">
  <div class="stat"><div class="n"><?= (int)$tot['n'] ?></div><div class="l">Payment Records</div></div>
  <div class="stat"><div class="n">৳<?= money($tot['ok']) ?></div><div class="l">Successful Volume</div></div>
</div>

<form method="get" class="flex gap mb-2" style="flex-wrap:wrap;max-width:760px">
  <input name="q" placeholder="Txn / order / user" value="<?= e($q) ?>">
  <select name="gw">
    <option value="">Any gateway</option>
    <?php foreach ($gateways as $g): ?>
      <option value="<?= e($g) ?>" <?= $gw===$g?'selected':'' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="st">
    <option value="">Any status</option>
    <?php foreach (['initiated','success','failed','refunded'] as $s): ?>
      <option value="<?= $s ?>" <?= $stt===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary">Filter</button>
</form>

<div class="table-wrap"><table>
  <tr><th>ID</th><th>Order</th><th>User</th><th>Gateway</th>
      <th>Txn ID</th><th>Amount</th><th>Status</th><th>Date</th></tr>
  <?php foreach ($rows as $p): ?>
    <tr>
      <td class="mono"><?= (int)$p['id'] ?></td>
      <td class="mono"><?= e($p['order_no']) ?></td>
      <td><?= e($p['name']) ?><br>
        <span class="muted" style="font-size:.8rem"><?= e($p['email']) ?></span></td>
      <td><span class="pill"><?= e($p['gateway']) ?></span></td>
      <td class="mono muted" style="font-size:.8rem"><?= e($p['txn_id'] ?? '—') ?></td>
      <td class="mono">৳<?= money($p['amount']) ?></td>
      <td>
        <span class="badge b-<?=
          $p['status']==='success' ? 'approved' :
          ($p['status']==='failed' ? 'failed' :
          ($p['status']==='refunded' ? 'refunded' : 'pending')) ?>">
          <?= e($p['status']) ?>
        </span>
      </td>
      <td class="muted mono" style="font-size:.8rem"><?= e($p['created_at']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">No payments found.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

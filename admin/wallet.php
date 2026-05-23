<?php
$pageTitle = 'Wallet Transactions';
$active = 'wallet.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? '';

$sql = "SELECT w.*, u.name, u.email
          FROM wallet_transactions w
          JOIN users u ON u.id = w.user_id";
$cond = [];
$params = [];
if ($q !== '') {
    $cond[] = '(u.name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if (in_array($type, ['credit', 'debit'], true)) {
    $cond[] = 'w.type = ?';
    $params[] = $type;
}
if ($cond) {
    $sql .= ' WHERE ' . implode(' AND ', $cond);
}
$sql .= ' ORDER BY w.id DESC LIMIT 500';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$tot = db()->query(
    "SELECT
       COALESCE(SUM(CASE WHEN type='credit' THEN amount END),0) cr,
       COALESCE(SUM(CASE WHEN type='debit'  THEN amount END),0) dr,
       COUNT(*) n
     FROM wallet_transactions"
)->fetch();

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-3 mb-2">
  <div class="stat"><div class="n"><?= (int)$tot['n'] ?></div><div class="l">Transactions</div></div>
  <div class="stat"><div class="n">৳<?= money($tot['cr']) ?></div><div class="l">Total Credited</div></div>
  <div class="stat"><div class="n">৳<?= money($tot['dr']) ?></div><div class="l">Total Debited</div></div>
</div>

<form method="get" class="flex gap mb-2" style="max-width:560px">
  <input name="q" placeholder="Search user name / email" value="<?= e($q) ?>">
  <select name="type">
    <option value="">All types</option>
    <option value="credit" <?= $type==='credit'?'selected':'' ?>>Credit</option>
    <option value="debit"  <?= $type==='debit'?'selected':'' ?>>Debit</option>
  </select>
  <button class="btn btn-primary">Filter</button>
</form>

<div class="table-wrap"><table>
  <tr><th>ID</th><th>User</th><th>Type</th><th>Amount</th>
      <th>Balance After</th><th>Reason</th><th>Date</th></tr>
  <?php foreach ($rows as $w): ?>
    <tr>
      <td class="mono"><?= (int)$w['id'] ?></td>
      <td><?= e($w['name']) ?><br><span class="muted" style="font-size:.8rem"><?= e($w['email']) ?></span></td>
      <td>
        <span class="badge b-<?= $w['type']==='credit'?'approved':'failed' ?>">
          <?= e($w['type']) ?>
        </span>
      </td>
      <td class="mono"><?= $w['type']==='credit'?'+':'-' ?>৳<?= money($w['amount']) ?></td>
      <td class="mono">৳<?= money($w['balance_after']) ?></td>
      <td class="muted"><?= e($w['reason']) ?></td>
      <td class="muted mono" style="font-size:.8rem"><?= e($w['created_at']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No transactions found.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

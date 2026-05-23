<?php
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();
$oid = (int) ($_GET['order'] ?? 0);
$st = db()->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
$st->execute([$oid, $U['id']]);
$o = $st->fetch();
if (!$o) {
    die('Invoice not found.');
}
$site = setting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8">
<title>Invoice <?= e($o['order_no']) ?></title>
<style>
  body{font-family:'Segoe UI',Arial,sans-serif;color:#1a1a1a;max-width:760px;margin:36px auto;padding:0 24px}
  .top{display:flex;justify-content:space-between;border-bottom:3px solid #c6f24e;padding-bottom:18px}
  h1{margin:0;font-size:1.6rem}
  .muted{color:#666;font-size:.9rem}
  table{width:100%;border-collapse:collapse;margin-top:26px}
  th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #ddd}
  th{background:#f4f6f2;font-size:.8rem;text-transform:uppercase;letter-spacing:.05em}
  .tot{font-size:1.3rem;font-weight:700}
  .right{text-align:right}
  .badge{padding:3px 10px;border-radius:999px;font-size:.75rem;background:#eef;display:inline-block}
  @media print{.noprint{display:none}}
</style></head>
<body onload="window.print()">
  <div class="top">
    <div><h1><?= e($site) ?></h1><div class="muted">Software &amp; Digital Services<br>Dhaka, Bangladesh</div></div>
    <div class="right"><h2 style="margin:0">INVOICE</h2>
      <div class="muted"><?= e($o['order_no']) ?><br><?= date('M j, Y', strtotime($o['created_at'])) ?></div></div>
  </div>

  <div style="margin-top:22px">
    <strong>Billed to</strong><br>
    <span class="muted"><?= e($U['name']) ?> · <?= e($U['email']) ?><?= $U['phone'] ? ' · ' . e($U['phone']) : '' ?></span>
  </div>

  <table>
    <tr><th>Description</th><th class="right">Amount</th></tr>
    <tr><td><?= e($o['service_title']) ?></td><td class="right">৳<?= money($o['base_price']) ?></td></tr>
    <?php if ((float)$o['discount']>0): ?>
      <tr><td>Points discount (<?= (int)$o['points_used'] ?> pts)</td><td class="right">−৳<?= money($o['discount']) ?></td></tr>
    <?php endif; ?>
    <?php if ((float)$o['wallet_used']>0): ?>
      <tr><td>Wallet applied</td><td class="right">−৳<?= money($o['wallet_used']) ?></td></tr>
    <?php endif; ?>
    <tr><td class="tot">Total Paid</td><td class="right tot">৳<?= money($o['final_amount']) ?></td></tr>
  </table>

  <p style="margin-top:18px">Order status: <span class="badge"><?= e($o['order_status']) ?></span>
     &nbsp; Payment: <span class="badge"><?= e($o['payment_status']) ?></span></p>

  <p class="muted" style="margin-top:40px">Thank you for choosing <?= e($site) ?>. This is a system-generated invoice.</p>
  <button class="noprint" onclick="window.print()" style="margin-top:20px;padding:10px 18px;cursor:pointer">Print / Save PDF</button>
</body></html>

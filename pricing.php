<?php
$pageKey = "pricing";
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Pricing';
$svc = safe_query("SELECT * FROM services WHERE status='active' ORDER BY price ASC");
$loggedIn = (bool) current_user();
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('pricing_tag','Transparent pricing')) ?></span>
    <h2><?= e(content('pricing_title','Honest rates. Real value.')) ?></h2>
    <p class="muted"><?= e(content('pricing_sub','Pricing is shown to registered members. Sign up free to see exact prices and pay with wallet credit or referral points.')) ?></p>
  </div>

  <?php if ($loggedIn): ?>
    <div class="table-wrap reveal"><table>
      <tr><th>Service</th><th>Base Price</th><th>Discount</th><th>You Pay</th><th></th></tr>
      <?php foreach ($svc as $s): $f = (float)$s['price'] - (float)$s['discount']; ?>
        <tr>
          <td><?= e($s['title']) ?></td>
          <td class="mono">৳<?= money($s['price']) ?></td>
          <td class="mono"><?= $s['discount']>0 ? '৳' . money($s['discount']) : '—' ?></td>
          <td class="mono" style="color:var(--accent)">৳<?= money($f) ?></td>
          <td><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/service.php?slug=<?= e($s['slug']) ?>">Order</a></td>
        </tr>
      <?php endforeach; ?>
    </table></div>

  <?php else: ?>
    <div class="grid grid-3">
      <?php foreach ($svc as $s): ?>
        <div class="card reveal">
          <span class="tag">#<?= e(str_pad((string)$s['id'],3,'0',STR_PAD_LEFT)) ?></span>
          <h3><?= e($s['title']) ?></h3>
          <p class="muted" style="font-size:.9rem"><?= e(mb_strimwidth($s['description'] ?? '',0,100,'…')) ?></p>
          <div class="price-mini"><span class="lock-ic">🔒</span> Login to see price</div>
          <div class="flex gap mt-1">
            <a class="btn btn-primary btn-sm" style="flex:1" href="<?= BASE_URL ?>/login.php?next=<?= urlencode('/service.php?slug=' . $s['slug']) ?>">Login</a>
            <a class="btn btn-ghost btn-sm" style="flex:1" href="<?= BASE_URL ?>/contact.php?service=<?= urlencode($s['title']) ?>">Get quote</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="reveal" style="text-align:center;margin-top:48px;padding:36px;border:1px solid var(--line);background:var(--panel)">
      <h3 style="margin-top:0">Want to see real numbers?</h3>
      <p class="muted">Create a free account and instantly unlock pricing, wallet payments and referral rewards.</p>
      <?php $signupBonus = (int) (all_settings()['signup_bonus_points'] ?? 0); ?>
      <?php if ($signupBonus > 0): ?>
        <p style="color:var(--accent);font-family:var(--mono);font-size:.9rem">🎁 Get <?= $signupBonus ?> bonus points on signup</p>
      <?php endif; ?>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php">Create free account</a>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/login.php">Login</a>
    </div>
  <?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>

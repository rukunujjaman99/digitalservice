<?php
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();
$active = $active ?? '';
$pageTitle = $pageTitle ?? 'Dashboard';
$unread = (int) (function () use ($U) {
    $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $s->execute([$U['id']]);
    return $s->fetchColumn();
})();
function navlink(string $file, string $label, string $active): string
{
    $cls = $active === $file ? 'active' : '';
    return '<a class="' . $cls . '" href="' . BASE_URL . '/user/' . $file . '">' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e(setting('site_name', APP_NAME)) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= e(theme_font_url()) ?>" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style><?= theme_inline_css() ?></style>
</head>
<body>
<div class="dash">
  <aside class="side">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <?php
        $logoText = setting('logo_text', setting('site_name', 'SoftBiz'));
        $half = (int) ceil(mb_strlen($logoText) / 2);
        echo e(mb_substr($logoText, 0, $half)) . '<b>' . e(mb_substr($logoText, $half)) . '</b>';
      ?>
      <span class="muted" style="font-size:.7rem;margin-left:6px">user</span>
    </a>
    <?= navlink('dashboard.php',     'Overview',     $active) ?>
    <?= navlink('profile.php',       'My Profile',   $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Earn</div>
    <?= navlink('referrals.php',     'Referrals',    $active) ?>
    <?= navlink('wallet.php',        'Wallet',       $active) ?>
    <?= navlink('withdraw.php',      'Withdraw',     $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Shop</div>
    <?= navlink('services.php',      'Buy Services', $active) ?>
    <?= navlink('orders.php',        'My Orders',    $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Account</div>
    <?= navlink('notifications.php', 'Notifications' . ($unread ? ' (' . $unread . ')' : ''), $active) ?>
    <a href="<?= BASE_URL ?>/logout.php" style="color:var(--danger);margin-top:18px">Logout</a>
  </aside>
  <main class="main">
    <div class="topbar">
      <button id="sideToggle" class="btn btn-ghost btn-sm" style="display:none">≡</button>
      <h1><?= e($pageTitle) ?></h1>
      <div class="sp"></div>
      <span class="pill"><?= e($U['name']) ?></span>
    </div>
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= $f['t'] === 'error' ? 'danger' : e($f['t']) ?>"><?= e($f['m']) ?></div>
    <?php endforeach; ?>

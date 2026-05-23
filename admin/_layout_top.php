<?php
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();
$active = $active ?? '';
$pageTitle = $pageTitle ?? 'Admin';
function anav(string $f, string $l, string $active): string
{
    $c = $active === $f ? 'active' : '';
    return '<a class="' . $c . '" href="' . BASE_URL . '/admin/' . $f . '">' . $l . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — Admin</title>
<link href="<?= e(theme_font_url()) ?>" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style><?= theme_inline_css() ?></style>
</head><body>
<div class="dash">
  <aside class="side">
    <a class="brand" href="<?= BASE_URL ?>/admin/dashboard.php">Soft<b>Biz</b> <span class="muted" style="font-size:.7rem">admin</span></a>
    <?= anav('dashboard.php',   'Dashboard',     $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Users & Money</div>
    <?= anav('users.php',       'Users',         $active) ?>
    <?= anav('referrals.php',   'Referrals',     $active) ?>
    <?= anav('wallet.php',      'Wallet Tx',     $active) ?>
    <?= anav('orders.php',      'Orders',        $active) ?>
    <?= anav('payments.php',    'Payments',      $active) ?>
    <?= anav('withdrawals.php', 'Withdrawals',   $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Catalog</div>
    <?= anav('services.php',    'Services',      $active) ?>
    <?= anav('projects.php',    'Projects',      $active) ?>
    <?= anav('cms.php',         'Blog / CMS',    $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Site Content</div>
    <?= anav('content.php',     'Section Copy',  $active) ?>
    <?= anav('hero.php',        'Hero Slider',   $active) ?>
    <?= anav('features.php',    'Why Choose Us', $active) ?>
    <?= anav('testimonials.php','Testimonials',  $active) ?>
    <?= anav('faqs.php',        'FAQs',          $active) ?>
    <?= anav('pages.php',       'Pages (WYSIWYG)', $active) ?>
    <?= anav('media.php',       'Media Library', $active) ?>
    <div class="muted mono" style="font-size:.65rem;text-transform:uppercase;margin:14px 0 4px;letter-spacing:.1em">Configuration</div>
    <?= anav('menus.php',       'Header/Footer', $active) ?>
    <?= anav('seo.php',         'SEO Manager',   $active) ?>
    <?= anav('theme.php',       'Theme & Fonts', $active) ?>
    <?= anav('settings.php',    'Settings',      $active) ?>
    <a href="<?= BASE_URL ?>/admin/logout.php" style="color:var(--danger);margin-top:18px">Logout</a>
  </aside>
  <main class="main">
    <div class="topbar">
      <button id="sideToggle" class="btn btn-ghost btn-sm" style="display:none">≡</button>
      <h1><?= e($pageTitle) ?></h1>
      <div class="sp"></div>
      <span class="pill"><?= e($A['name']) ?></span>
    </div>
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= $f['t'] === 'error' ? 'danger' : e($f['t']) ?>"><?= e($f['m']) ?></div>
    <?php endforeach; ?>

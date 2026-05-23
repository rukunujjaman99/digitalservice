<?php
require_once __DIR__ . '/functions.php';
$u = current_user();
$S = all_settings();
$T = theme_tokens();
$seo = seo_for($pageKey ?? 'home');
$pageTitle = $pageTitle ?? $seo['title'];
$siteName = $S['site_name'] ?? APP_NAME;
$logoText = $S['logo_text'] ?? $siteName;
$logoImg  = $S['logo_image'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e($siteName) ?></title>
<meta name="description" content="<?= e($seo['desc']) ?>">
<meta name="keywords"    content="<?= e($seo['keywords']) ?>">
<meta property="og:title"       content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($seo['desc']) ?>">
<meta property="og:type"        content="website">
<?php if ($seo['og_image']): ?>
<meta property="og:image" content="<?= e(upload_url($seo['og_image'], 'media')) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= e(theme_font_url()) ?>" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style><?= theme_inline_css() ?></style>
</head>
<body>
<nav class="nav">
  <div class="container">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <?php if ($logoImg): ?>
        <img src="<?= e(upload_url($logoImg, 'media')) ?>" alt="<?= e($siteName) ?>" style="height:32px;vertical-align:middle">
      <?php else: ?>
        <?php
          // first half normal, second half bold (e.g. "Soft" + "Biz")
          $lt = $logoText;
          $half = (int) ceil(mb_strlen($lt) / 2);
          $a = mb_substr($lt, 0, $half);
          $b = mb_substr($lt, $half);
        ?>
        <?= e($a) ?><b><?= e($b) ?></b>
      <?php endif; ?>
    </a>
    <button class="nav-toggle" aria-label="Menu">≡</button>
    <div class="nav-links">
      <?php foreach (menu_items('header') as $mi): ?>
        <a href="<?= BASE_URL . e($mi['url']) ?>"><?= e($mi['label']) ?></a>
      <?php endforeach; ?>
      <?php if ($u): ?>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/dashboard.php">Dashboard</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php">Login</a>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Get Started</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

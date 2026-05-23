<?php
$pageTitle = 'SEO Manager';
$active = 'seo.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

/* Allowed page keys (matches $pageKey values used by public pages) */
$PAGES = [
    'home'      => 'Home',
    'about'     => 'About',
    'services'  => 'Services',
    'portfolio' => 'Portfolio',
    'pricing'   => 'Pricing',
    'blog'      => 'Blog',
    'faq'       => 'FAQ',
    'contact'   => 'Contact',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';

    if ($act === 'save_defaults') {
        $upd = db()->prepare(
            'INSERT INTO settings (skey, svalue) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
        );
        foreach (['seo_default_title', 'seo_default_description', 'seo_default_keywords'] as $k) {
            if (array_key_exists($k, $_POST)) {
                $upd->execute([$k, trim((string) $_POST[$k])]);
            }
        }
        if (!empty($_FILES['default_og']['name']) && $_FILES['default_og']['error'] === UPLOAD_ERR_OK) {
            $name = admin_upload_image('default_og', 'media', 'og');
            if ($name) {
                $upd->execute(['seo_default_og_image', $name]);
            }
        }
        if (isset($_POST['clear_default_og'])) {
            $upd->execute(['seo_default_og_image', '']);
        }
        flash('Default SEO saved.');
    } elseif ($act === 'save_page') {
        $key = trim($_POST['page_key'] ?? '');
        if (!isset($PAGES[$key])) {
            flash('Invalid page key.', 'error');
            redirect(BASE_URL . '/admin/seo.php');
        }
        $title = trim($_POST['meta_title']    ?? '');
        $desc  = trim($_POST['meta_desc']     ?? '');
        $keys  = trim($_POST['meta_keywords'] ?? '');

        /* Optional OG image upload */
        $newOg = null;
        if (!empty($_FILES['og_image']['name']) && $_FILES['og_image']['error'] === UPLOAD_ERR_OK) {
            $newOg = admin_upload_image('og_image', 'media', 'og');
        }
        $clearOg = isset($_POST['clear_og']);

        /* Fetch existing to keep og if no new one uploaded */
        $st = db()->prepare('SELECT og_image FROM seo_pages WHERE page_key=?');
        $st->execute([$key]);
        $existing = $st->fetchColumn();
        if ($clearOg) {
            $finalOg = '';
        } elseif ($newOg) {
            $finalOg = $newOg;
        } else {
            $finalOg = $existing ?: '';
        }

        db()->prepare(
            'INSERT INTO seo_pages (page_key, meta_title, meta_desc, meta_keywords, og_image)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE meta_title=VALUES(meta_title),
                                     meta_desc=VALUES(meta_desc),
                                     meta_keywords=VALUES(meta_keywords),
                                     og_image=VALUES(og_image)'
        )->execute([$key, $title, $desc, $keys, $finalOg]);
        flash('SEO for "' . $PAGES[$key] . '" saved.');
    }
    redirect(BASE_URL . '/admin/seo.php');
}

/* Load existing per-page rows keyed by page_key */
$rows = [];
foreach (db()->query('SELECT * FROM seo_pages')->fetchAll() as $r) {
    $rows[$r['page_key']] = $r;
}
$S = all_settings();

include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3>Default (Fallback) SEO</h3>
  <p class="muted" style="font-size:.9rem">Used when a page has no override. The full meta tags are emitted in <code>includes/header.php</code> for every public page.</p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save_defaults">
    <label>Default Meta Title</label>
    <input name="seo_default_title" value="<?= e($S['seo_default_title'] ?? '') ?>" maxlength="200">

    <label>Default Meta Description</label>
    <textarea name="seo_default_description" rows="2" maxlength="320"><?= e($S['seo_default_description'] ?? '') ?></textarea>

    <label>Default Keywords</label>
    <input name="seo_default_keywords" value="<?= e($S['seo_default_keywords'] ?? '') ?>" placeholder="comma, separated, keywords">

    <label>Default OG / Social Share Image</label>
    <?php $dog = $S['seo_default_og_image'] ?? ''; ?>
    <?php if ($dog): ?>
      <img src="<?= e(upload_url($dog, 'media')) ?>" style="height:80px;border:1px solid var(--line);margin-bottom:6px">
      <label style="display:flex;align-items:center;gap:6px;font-size:.8rem">
        <input type="checkbox" name="clear_default_og" value="1" style="width:auto"> Remove default OG image
      </label>
    <?php endif; ?>
    <input type="file" name="default_og" accept="image/*">

    <button class="btn btn-primary" style="margin-top:14px">Save Defaults</button>
  </form>
</div>

<h3 style="margin-top:24px">Per-Page Overrides</h3>
<p class="muted" style="font-size:.9rem;margin-bottom:14px">
  Each public page sets its own <code>$pageKey</code>. Override the meta tags for any page below — leave fields blank to inherit defaults.
</p>

<?php foreach ($PAGES as $key => $label):
    $r = $rows[$key] ?? ['meta_title' => '', 'meta_desc' => '', 'meta_keywords' => '', 'og_image' => '']; ?>
  <details class="acc" style="margin-bottom:10px">
    <summary>
      <span><strong><?= e($label) ?></strong> <span class="muted mono" style="font-size:.7rem">/<?= e($key === 'home' ? 'index.php' : $key . '.php') ?></span></span>
    </summary>
    <div class="body">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="act" value="save_page">
        <input type="hidden" name="page_key" value="<?= e($key) ?>">

        <label>Meta Title</label>
        <input name="meta_title" value="<?= e($r['meta_title'] ?? '') ?>" maxlength="200"
          placeholder="Leave blank to inherit default">

        <label>Meta Description</label>
        <textarea name="meta_desc" rows="2" maxlength="320" placeholder="Leave blank to inherit default"><?= e($r['meta_desc'] ?? '') ?></textarea>

        <label>Keywords</label>
        <input name="meta_keywords" value="<?= e($r['meta_keywords'] ?? '') ?>" placeholder="comma, separated">

        <label>Page OG / Social Image</label>
        <?php if (!empty($r['og_image'])): ?>
          <img src="<?= e(upload_url($r['og_image'], 'media')) ?>" style="height:80px;border:1px solid var(--line);margin-bottom:6px">
          <label style="display:flex;align-items:center;gap:6px;font-size:.8rem">
            <input type="checkbox" name="clear_og" value="1" style="width:auto"> Remove this OG image
          </label>
        <?php endif; ?>
        <input type="file" name="og_image" accept="image/*">

        <button class="btn btn-primary" style="margin-top:12px">Save <?= e($label) ?> SEO</button>
        <a class="btn btn-ghost btn-sm" target="_blank"
           href="<?= BASE_URL . '/' . ($key === 'home' ? 'index.php' : $key . '.php') ?>">
          View page →
        </a>
      </form>
    </div>
  </details>
<?php endforeach; ?>

<?php include __DIR__ . '/_layout_bottom.php'; ?>

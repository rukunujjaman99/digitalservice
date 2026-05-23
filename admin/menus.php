<?php
$pageTitle = 'Header & Footer';
$active = 'menus.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'add') {
        $loc = ($_POST['location'] ?? 'header') === 'footer' ? 'footer' : 'header';
        $lbl = trim($_POST['label'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $sort = (int) ($_POST['sort_order'] ?? 0);
        if ($lbl !== '' && $url !== '') {
            db()->prepare(
                "INSERT INTO menu_items (location,label,url,sort_order,status)
                 VALUES (?,?,?,?, 'active')"
            )->execute([$loc, $lbl, $url, $sort]);
            flash('Menu item added.');
        }
    } elseif ($act === 'update') {
        $ids  = $_POST['id']     ?? [];
        $lbls = $_POST['label']  ?? [];
        $urls = $_POST['url']    ?? [];
        $srts = $_POST['sort']   ?? [];
        $stat = $_POST['status'] ?? [];
        if (is_array($ids)) {
            $upd = db()->prepare(
                'UPDATE menu_items SET label=?, url=?, sort_order=?, status=? WHERE id=?'
            );
            foreach ($ids as $i => $id) {
                $upd->execute([
                    trim($lbls[$i] ?? ''),
                    trim($urls[$i] ?? ''),
                    (int) ($srts[$i] ?? 0),
                    ($stat[$i] ?? 'active') === 'inactive' ? 'inactive' : 'active',
                    (int) $id,
                ]);
            }
            flash('Menu items updated.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM menu_items WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Menu item deleted.');
    } elseif ($act === 'socials') {
        $upd = db()->prepare(
            'INSERT INTO settings (skey, svalue) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
        );
        foreach (['logo_text', 'footer_about', 'footer_copyright',
                 'social_facebook', 'social_twitter', 'social_linkedin',
                 'social_instagram', 'social_youtube'] as $k) {
            if (array_key_exists($k, $_POST)) {
                $upd->execute([$k, trim((string) $_POST[$k])]);
            }
        }
        if (!empty($_FILES['logo_image_file']['name']) && $_FILES['logo_image_file']['error'] === UPLOAD_ERR_OK) {
            require_once __DIR__ . '/_helpers.php';
            $name = admin_upload_image('logo_image_file', 'media', 'logo');
            if ($name) {
                $upd->execute(['logo_image', $name]);
            }
        }
        if (isset($_POST['clear_logo'])) {
            $upd->execute(['logo_image', '']);
        }
        flash('Header/footer settings saved.');
    }
    redirect(BASE_URL . '/admin/menus.php');
}

$header = db()->query("SELECT * FROM menu_items WHERE location='header' ORDER BY sort_order, id")->fetchAll();
$footer = db()->query("SELECT * FROM menu_items WHERE location='footer' ORDER BY sort_order, id")->fetchAll();
$S = all_settings();
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3>Branding & Social Links</h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="socials">
    <div class="grid grid-2" style="gap:18px">
      <div>
        <label>Site / Logo text</label>
        <input name="logo_text" value="<?= e($S['logo_text'] ?? '') ?>">
        <label>Logo image (optional, replaces text)</label>
        <?php if (!empty($S['logo_image'])): ?>
          <img src="<?= e(upload_url($S['logo_image'], 'media')) ?>" style="height:36px;border:1px solid var(--line);margin-bottom:6px">
          <label style="display:flex;align-items:center;gap:6px;font-size:.8rem">
            <input type="checkbox" name="clear_logo" value="1" style="width:auto"> Remove current logo
          </label>
        <?php endif; ?>
        <input type="file" name="logo_image_file" accept="image/*">
        <label>Footer about text</label>
        <textarea name="footer_about" rows="3"><?= e($S['footer_about'] ?? '') ?></textarea>
        <label>Footer copyright</label>
        <input name="footer_copyright" value="<?= e($S['footer_copyright'] ?? '') ?>">
      </div>
      <div>
        <label>Facebook URL</label>
        <input type="url" name="social_facebook" value="<?= e($S['social_facebook'] ?? '') ?>">
        <label>Twitter / X URL</label>
        <input type="url" name="social_twitter" value="<?= e($S['social_twitter'] ?? '') ?>">
        <label>LinkedIn URL</label>
        <input type="url" name="social_linkedin" value="<?= e($S['social_linkedin'] ?? '') ?>">
        <label>Instagram URL</label>
        <input type="url" name="social_instagram" value="<?= e($S['social_instagram'] ?? '') ?>">
        <label>YouTube URL</label>
        <input type="url" name="social_youtube" value="<?= e($S['social_youtube'] ?? '') ?>">
      </div>
    </div>
    <button class="btn btn-primary" style="margin-top:14px">Save Branding</button>
  </form>
</div>

<?php
function render_menu_block(array $items, string $loc): void
{ ?>
  <h3 style="margin-top:28px">— <?= strtoupper(e($loc)) ?> MENU —</h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="update">
    <div class="table-wrap"><table>
      <tr><th>#</th><th>Label</th><th>URL</th><th>Sort</th><th>Status</th><th>Action</th></tr>
      <?php foreach ($items as $m): ?>
        <tr>
          <td class="mono"><?= (int)$m['id'] ?></td>
          <td><input name="label[]" value="<?= e($m['label']) ?>" required></td>
          <td><input name="url[]" value="<?= e($m['url']) ?>" required></td>
          <td><input type="number" name="sort[]" value="<?= (int)$m['sort_order'] ?>" style="width:70px"></td>
          <td>
            <select name="status[]">
              <option value="active"   <?= $m['status']==='active'?'selected':'' ?>>Active</option>
              <option value="inactive" <?= $m['status']==='inactive'?'selected':'' ?>>Inactive</option>
            </select>
            <input type="hidden" name="id[]" value="<?= (int)$m['id'] ?>">
          </td>
          <td></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?>
        <tr><td colspan="6" class="muted" style="text-align:center;padding:14px">No items.</td></tr>
      <?php endif; ?>
    </table></div>
    <button class="btn btn-primary" style="margin-top:10px">Save <?= e($loc) ?> menu</button>
  </form>

  <?php if ($items): ?>
    <div class="card" style="padding:14px;margin-top:10px">
      <strong>Delete an item:</strong>
      <?php foreach ($items as $m): ?>
        <form method="post" style="display:inline-block;margin:4px"
              onsubmit="return confirm('Delete <?= e(addslashes($m['label'])) ?>?')">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="btn btn-ghost btn-sm"><?= e($m['label']) ?> ×</button>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="card" style="margin-top:14px;padding:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="add">
    <input type="hidden" name="location" value="<?= e($loc) ?>">
    <strong>Add a new item:</strong>
    <div class="flex gap" style="flex-wrap:wrap;margin-top:6px">
      <input name="label" placeholder="Label" required style="flex:1;min-width:120px">
      <input name="url" placeholder="URL (e.g. /pricing.php)" required style="flex:2;min-width:200px">
      <input type="number" name="sort_order" placeholder="0" value="99" style="width:90px">
      <button class="btn btn-primary btn-sm">+ Add</button>
    </div>
  </form>
<?php } ?>

<?php render_menu_block($header, 'header'); ?>
<?php render_menu_block($footer, 'footer'); ?>

<?php include __DIR__ . '/_layout_bottom.php'; ?>

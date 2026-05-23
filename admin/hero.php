<?php
$pageTitle = 'Hero Slider';
$active = 'hero.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id       = (int) ($_POST['id'] ?? 0);
        $title    = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $label    = trim($_POST['cta_label'] ?? '');
        $url      = trim($_POST['cta_url'] ?? '');
        $sort     = (int) ($_POST['sort_order'] ?? 0);
        $status   = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($title === '') {
            flash('Title required.', 'error');
            redirect(BASE_URL . '/admin/hero.php');
        }
        $img = admin_upload_image('image', 'hero', 'hero');
        if ($id > 0) {
            $st = db()->prepare('SELECT image FROM hero_slides WHERE id=?');
            $st->execute([$id]);
            $oldImg = $st->fetchColumn();
            $final = $img ?: ($oldImg ?: null);
            db()->prepare(
                'UPDATE hero_slides
                    SET title=?, subtitle=?, cta_label=?, cta_url=?, image=?, sort_order=?, status=?
                  WHERE id=?'
            )->execute([$title, $subtitle, $label, $url, $final, $sort, $status, $id]);
            flash("Slide #$id updated.");
        } else {
            db()->prepare(
                'INSERT INTO hero_slides
                  (title, subtitle, cta_label, cta_url, image, sort_order, status)
                 VALUES (?,?,?,?,?,?,?)'
            )->execute([$title, $subtitle, $label, $url, $img, $sort, $status]);
            flash('Slide created.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM hero_slides WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Slide deleted.');
    } elseif ($act === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT status FROM hero_slides WHERE id=?');
        $st->execute([$id]);
        $new = $st->fetchColumn() === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE hero_slides SET status=? WHERE id=?')->execute([$new, $id]);
        flash("Slide #$id set to $new.");
    }
    redirect(BASE_URL . '/admin/hero.php');
}

$rows = db()->query('SELECT * FROM hero_slides ORDER BY sort_order, id')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM hero_slides WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3><?= $edit ? 'Edit Slide #' . (int)$edit['id'] : 'New Slide' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="grid grid-2" style="gap:18px">
      <div>
        <label>Title</label>
        <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
        <label>Subtitle</label>
        <textarea name="subtitle" rows="2"><?= e($edit['subtitle'] ?? '') ?></textarea>
      </div>
      <div>
        <label>CTA Button Label</label>
        <input name="cta_label" value="<?= e($edit['cta_label'] ?? '') ?>" placeholder="e.g. Learn more">
        <label>CTA URL (relative or full)</label>
        <input name="cta_url" value="<?= e($edit['cta_url'] ?? '') ?>" placeholder="/services.php or https://...">
        <div class="flex gap">
          <div style="flex:1">
            <label>Sort order</label>
            <input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? '0') ?>">
          </div>
          <div style="flex:1">
            <label>Status</label>
            <select name="status">
              <option value="active"   <?= (($edit['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option>
              <option value="inactive" <?= (($edit['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>
      </div>
    </div>
    <label>Image <?= $edit && $edit['image'] ? '(leave empty to keep current)' : '' ?></label>
    <?php if ($edit && $edit['image']): ?>
      <img src="<?= e(upload_url($edit['image'], 'hero')) ?>" style="height:60px;border:1px solid var(--line);margin-bottom:8px">
    <?php endif; ?>
    <input type="file" name="image" accept="image/*">
    <button class="btn btn-primary" style="margin-top:14px">
      <?= $edit ? 'Update Slide' : 'Add Slide' ?>
    </button>
    <?php if ($edit): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/hero.php">Cancel</a><?php endif; ?>
  </form>
</div>

<h3>All Slides</h3>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Image</th><th>Title</th><th>CTA</th><th>Sort</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td><?php if ($r['image']): ?>
        <img src="<?= e(upload_url($r['image'], 'hero')) ?>" style="height:46px;width:80px;object-fit:cover;border:1px solid var(--line)">
      <?php else: ?><span class="muted">—</span><?php endif; ?></td>
      <td><?= e($r['title']) ?><br><span class="muted" style="font-size:.8rem"><?= e(mb_strimwidth($r['subtitle'] ?? '', 0, 60, '…')) ?></span></td>
      <td class="muted mono" style="font-size:.8rem"><?= e($r['cta_label'] ?: '—') ?><br><?= e($r['cta_url'] ?: '') ?></td>
      <td class="mono"><?= (int)$r['sort_order'] ?></td>
      <td><span class="badge b-<?= $r['status']==='active'?'approved':'failed' ?>"><?= e($r['status']) ?></span></td>
      <td>
        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="toggle">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm"><?= $r['status']==='active'?'Disable':'Enable' ?></button>
        </form>
        <form method="post" onsubmit="return confirm('Delete slide?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm">Del</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No slides yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

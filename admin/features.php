<?php
$pageTitle = 'Why Choose Us';
$active = 'features.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $icon  = trim($_POST['icon'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $sort  = (int) ($_POST['sort_order'] ?? 0);
        $stat  = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($title === '') {
            flash('Title required.', 'error');
            redirect(BASE_URL . '/admin/features.php');
        }
        if ($id > 0) {
            db()->prepare(
                'UPDATE features
                    SET icon=?, title=?, description=?, sort_order=?, status=?
                  WHERE id=?'
            )->execute([$icon, $title, $desc, $sort, $stat, $id]);
            flash("Feature #$id updated.");
        } else {
            db()->prepare(
                'INSERT INTO features (icon, title, description, sort_order, status)
                 VALUES (?,?,?,?,?)'
            )->execute([$icon, $title, $desc, $sort, $stat]);
            flash('Feature created.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM features WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Feature deleted.');
    }
    redirect(BASE_URL . '/admin/features.php');
}

$rows = db()->query('SELECT * FROM features ORDER BY sort_order, id')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM features WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3" style="max-width:680px">
  <h3><?= $edit ? 'Edit Feature #' . (int)$edit['id'] : 'New Feature Block' ?></h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="flex gap">
      <div style="width:120px">
        <label>Icon (emoji or 1-2 chars)</label>
        <input name="icon" value="<?= e($edit['icon'] ?? '') ?>" maxlength="4" placeholder="⚡">
      </div>
      <div style="flex:1">
        <label>Title</label>
        <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      </div>
    </div>
    <label>Description</label>
    <textarea name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea>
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
    <button class="btn btn-primary" style="margin-top:14px">
      <?= $edit ? 'Update' : 'Create' ?>
    </button>
    <?php if ($edit): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/features.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="table-wrap"><table>
  <tr><th>#</th><th>Icon</th><th>Title</th><th>Description</th><th>Sort</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td style="font-size:1.4rem"><?= e($r['icon'] ?: '▸') ?></td>
      <td><?= e($r['title']) ?></td>
      <td class="muted" style="font-size:.85rem"><?= e(mb_strimwidth($r['description'] ?? '', 0, 90, '…')) ?></td>
      <td class="mono"><?= (int)$r['sort_order'] ?></td>
      <td><span class="badge b-<?= $r['status']==='active'?'approved':'failed' ?>"><?= e($r['status']) ?></span></td>
      <td>
        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm">Del</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No features yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

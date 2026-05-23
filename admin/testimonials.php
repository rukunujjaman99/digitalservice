<?php
$pageTitle = 'Testimonials';
$active = 'testimonials.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id     = (int) ($_POST['id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $desig  = trim($_POST['designation'] ?? '');
        $quote  = trim($_POST['quote'] ?? '');
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $sort   = (int) ($_POST['sort_order'] ?? 0);
        $stat   = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($name === '' || $quote === '') {
            flash('Name and quote are required.', 'error');
            redirect(BASE_URL . '/admin/testimonials.php');
        }
        $img = admin_upload_image('image', 'testimonials', 'testi');
        if ($id > 0) {
            $st = db()->prepare('SELECT image FROM testimonials WHERE id=?');
            $st->execute([$id]);
            $oldImg = $st->fetchColumn();
            $final = $img ?: ($oldImg ?: null);
            db()->prepare(
                'UPDATE testimonials
                    SET name=?, designation=?, quote=?, rating=?, image=?, sort_order=?, status=?
                  WHERE id=?'
            )->execute([$name, $desig, $quote, $rating, $final, $sort, $stat, $id]);
            flash("Testimonial #$id updated.");
        } else {
            db()->prepare(
                'INSERT INTO testimonials
                  (name, designation, quote, rating, image, sort_order, status)
                 VALUES (?,?,?,?,?,?,?)'
            )->execute([$name, $desig, $quote, $rating, $img, $sort, $stat]);
            flash('Testimonial created.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM testimonials WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Testimonial deleted.');
    }
    redirect(BASE_URL . '/admin/testimonials.php');
}

$rows = db()->query('SELECT * FROM testimonials ORDER BY sort_order, id')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM testimonials WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3><?= $edit ? 'Edit Testimonial #' . (int)$edit['id'] : 'New Testimonial' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="grid grid-2" style="gap:18px">
      <div>
        <label>Name</label>
        <input name="name" value="<?= e($edit['name'] ?? '') ?>" required>
        <label>Designation / Company</label>
        <input name="designation" value="<?= e($edit['designation'] ?? '') ?>">
        <label>Rating (1-5)</label>
        <input type="number" name="rating" min="1" max="5" value="<?= e($edit['rating'] ?? '5') ?>">
      </div>
      <div>
        <label>Avatar (optional)</label>
        <?php if ($edit && $edit['image']): ?>
          <img src="<?= e(upload_url($edit['image'], 'testimonials')) ?>" style="height:60px;border:1px solid var(--line);border-radius:50%;margin-bottom:8px">
        <?php endif; ?>
        <input type="file" name="image" accept="image/*">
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
    <label>Quote</label>
    <textarea name="quote" rows="4" required><?= e($edit['quote'] ?? '') ?></textarea>
    <button class="btn btn-primary" style="margin-top:14px">
      <?= $edit ? 'Update' : 'Create' ?>
    </button>
    <?php if ($edit): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/testimonials.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="table-wrap"><table>
  <tr><th>#</th><th>Avatar</th><th>Name</th><th>Rating</th><th>Quote</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td><?php if ($r['image']): ?>
        <img src="<?= e(upload_url($r['image'], 'testimonials')) ?>" style="height:38px;width:38px;object-fit:cover;border-radius:50%;border:1px solid var(--line)">
      <?php else: ?><span class="muted">—</span><?php endif; ?></td>
      <td><?= e($r['name']) ?><br><span class="muted" style="font-size:.8rem"><?= e($r['designation']) ?></span></td>
      <td style="color:var(--accent)"><?= str_repeat('★', (int)$r['rating']) ?></td>
      <td class="muted" style="font-size:.85rem;max-width:300px"><?= e(mb_strimwidth($r['quote'], 0, 110, '…')) ?></td>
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
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No testimonials yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

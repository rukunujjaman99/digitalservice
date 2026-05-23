<?php
$pageTitle = 'Services';
$active = 'services.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'item-' . substr(md5($s . microtime()), 0, 6);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';

    /* ---- Category actions ---- */
    if ($act === 'cat_add') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $slug = slugify($name);
            try {
                db()->prepare('INSERT INTO categories (name,slug) VALUES (?,?)')
                    ->execute([$name, $slug]);
                flash("Category \"$name\" added.");
            } catch (Throwable $ex) {
                flash('Category exists or invalid.', 'error');
            }
        }
        redirect(BASE_URL . '/admin/services.php');
    }
    if ($act === 'cat_del') {
        db()->prepare('DELETE FROM categories WHERE id=?')
            ->execute([(int) ($_POST['cid'] ?? 0)]);
        flash('Category deleted.');
        redirect(BASE_URL . '/admin/services.php');
    }

    /* ---- Service actions ---- */
    if ($act === 'svc_save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $cat   = ($_POST['category_id'] ?? '') === '' ? null : (int) $_POST['category_id'];
        $desc  = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $disc  = (float) ($_POST['discount'] ?? 0);
        $feat  = isset($_POST['is_featured']) ? 1 : 0;
        $stat  = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($title === '') {
            flash('Title is required.', 'error');
            redirect(BASE_URL . '/admin/services.php');
        }

        // Image upload (optional)
        $imageName = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $ok  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $ok, true) && $_FILES['image']['size'] <= 3 * 1024 * 1024) {
                $imageName = 'svc_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
                $dest = __DIR__ . '/../uploads/services/' . $imageName;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $imageName = null;
                    flash('Image upload failed (kept previous).', 'error');
                }
            } else {
                flash('Invalid image (jpg/png/webp/gif, max 3MB).', 'error');
            }
        }

        if ($id > 0) {
            $st = db()->prepare('SELECT slug,image FROM services WHERE id=?');
            $st->execute([$id]);
            $old = $st->fetch();
            $slug = $old['slug'] ?? slugify($title);
            $img  = $imageName ?: ($old['image'] ?? null);
            db()->prepare(
                'UPDATE services
                    SET category_id=?, title=?, description=?, price=?, discount=?,
                        image=?, is_featured=?, status=?
                  WHERE id=?'
            )->execute([$cat, $title, $desc, $price, $disc, $img, $feat, $stat, $id]);
            flash("Service #$id updated.");
        } else {
            $slug = slugify($title) . '-' . substr(md5(microtime()), 0, 4);
            db()->prepare(
                'INSERT INTO services
                   (category_id,title,slug,description,price,discount,image,is_featured,status)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([$cat, $title, $slug, $desc, $price, $disc, $imageName, $feat, $stat]);
            flash('Service created.');
        }
        redirect(BASE_URL . '/admin/services.php');
    }

    if ($act === 'svc_del') {
        db()->prepare('DELETE FROM services WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Service deleted.');
        redirect(BASE_URL . '/admin/services.php');
    }

    if ($act === 'svc_toggle') {
        $sid = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT status FROM services WHERE id=?');
        $st->execute([$sid]);
        $cur = $st->fetchColumn();
        $new = $cur === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE services SET status=? WHERE id=?')->execute([$new, $sid]);
        flash("Service #$sid set to $new.");
        redirect(BASE_URL . '/admin/services.php');
    }

    if ($act === 'svc_feature') {
        $sid = (int) ($_POST['id'] ?? 0);
        db()->prepare('UPDATE services SET is_featured = 1 - is_featured WHERE id=?')
            ->execute([$sid]);
        flash("Toggled featured for service #$sid.");
        redirect(BASE_URL . '/admin/services.php');
    }
}

$cats = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$svcs = db()->query(
    'SELECT s.*, c.name cat_name
       FROM services s
       LEFT JOIN categories c ON c.id = s.category_id
      ORDER BY s.id DESC'
)->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM services WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

include __DIR__ . '/_layout_top.php';
?>
<div class="grid-2">
  <div class="card">
    <h3><?= $edit ? 'Edit Service #' . (int)$edit['id'] : 'Add Service' ?></h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="svc_save">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
      <label>Title</label>
      <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      <label>Category</label>
      <select name="category_id">
        <option value="">— none —</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>"
            <?= (($edit['category_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <label>Description</label>
      <textarea name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea>
      <div class="flex gap">
        <div style="flex:1">
          <label>Price (৳)</label>
          <input type="number" step="0.01" name="price" value="<?= e($edit['price'] ?? '0') ?>">
        </div>
        <div style="flex:1">
          <label>Discount (৳)</label>
          <input type="number" step="0.01" name="discount" value="<?= e($edit['discount'] ?? '0') ?>">
        </div>
      </div>
      <label>Image <?= $edit && $edit['image'] ? '(leave empty to keep current)' : '' ?></label>
      <input type="file" name="image" accept="image/*">
      <label style="margin-top:10px;display:flex;align-items:center;gap:8px">
        <input type="checkbox" name="is_featured" value="1" style="width:auto"
          <?= !empty($edit['is_featured']) ? 'checked' : '' ?>> Featured service
      </label>
      <label>Status</label>
      <select name="status">
        <option value="active"   <?= (($edit['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option>
        <option value="inactive" <?= (($edit['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option>
      </select>
      <button class="btn btn-primary" style="margin-top:14px">
        <?= $edit ? 'Update Service' : 'Create Service' ?>
      </button>
      <?php if ($edit): ?>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/services.php">Cancel</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h3>Categories</h3>
    <form method="post" class="flex gap mb-2">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="cat_add">
      <input name="name" placeholder="New category name" required>
      <button class="btn btn-primary">Add</button>
    </form>
    <div class="table-wrap"><table>
      <tr><th>ID</th><th>Name</th><th>Slug</th><th></th></tr>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td class="mono"><?= (int)$c['id'] ?></td>
          <td><?= e($c['name']) ?></td>
          <td class="mono muted"><?= e($c['slug']) ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete category?')" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="act" value="cat_del">
              <input type="hidden" name="cid" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-ghost btn-sm">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$cats): ?>
        <tr><td colspan="4" class="muted" style="text-align:center;padding:14px">No categories.</td></tr>
      <?php endif; ?>
    </table></div>
  </div>
</div>

<h3 style="margin-top:24px">All Services</h3>
<div class="table-wrap"><table>
  <tr><th>ID</th><th>Title</th><th>Category</th><th>Price</th>
      <th>Discount</th><th>Featured</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($svcs as $s): ?>
    <tr>
      <td class="mono"><?= (int)$s['id'] ?></td>
      <td><?= e($s['title']) ?></td>
      <td class="muted"><?= e($s['cat_name'] ?? '—') ?></td>
      <td class="mono">৳<?= money($s['price']) ?></td>
      <td class="mono">৳<?= money($s['discount']) ?></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="svc_feature">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button class="btn btn-ghost btn-sm">
            <?= $s['is_featured'] ? '★ yes' : '☆ no' ?>
          </button>
        </form>
      </td>
      <td><span class="badge b-<?= $s['status']==='active'?'approved':'failed' ?>"><?= e($s['status']) ?></span></td>
      <td>
        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$s['id'] ?>">Edit</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="svc_toggle">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button class="btn btn-ghost btn-sm"><?= $s['status']==='active'?'Disable':'Enable' ?></button>
        </form>
        <form method="post" onsubmit="return confirm('Delete service?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="svc_del">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button class="btn btn-ghost btn-sm">Del</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$svcs): ?>
    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">No services yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

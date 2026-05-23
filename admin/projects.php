<?php
$pageTitle = 'Projects';
$active = 'projects.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id        = (int) ($_POST['id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $client    = trim($_POST['client'] ?? '');
        $category  = trim($_POST['category'] ?? '');
        $shortDesc = trim($_POST['short_desc'] ?? '');
        $desc      = trim($_POST['description'] ?? '');
        $tech      = trim($_POST['tech_stack'] ?? '');
        $url       = trim($_POST['project_url'] ?? '');
        $compOn    = trim($_POST['completed_on'] ?? '') ?: null;
        $featured  = isset($_POST['is_featured']) ? 1 : 0;
        $stat      = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($title === '') {
            flash('Title required.', 'error');
            redirect(BASE_URL . '/admin/projects.php');
        }

        // Cover image
        $cover = admin_upload_image('cover_image', 'projects', 'proj_cover');

        // Gallery (multiple)
        $newGallery = admin_upload_multi('gallery[]', 'projects', 'proj_g');

        if ($id > 0) {
            $st = db()->prepare('SELECT cover_image, gallery_json, slug FROM projects WHERE id=?');
            $st->execute([$id]);
            $old = $st->fetch();
            $finalCover = $cover ?: ($old['cover_image'] ?: null);
            $oldGallery = json_decode($old['gallery_json'] ?? '[]', true) ?: [];

            // Allow removing existing gallery images by checkbox
            $keep = $_POST['keep_gallery'] ?? [];
            $oldGallery = array_values(array_intersect($oldGallery, is_array($keep) ? $keep : []));
            $finalGallery = array_merge($oldGallery, $newGallery);

            db()->prepare(
                'UPDATE projects
                    SET title=?, client=?, category=?, short_desc=?, description=?,
                        cover_image=?, gallery_json=?, tech_stack=?, project_url=?,
                        completed_on=?, is_featured=?, status=?
                  WHERE id=?'
            )->execute([
                $title, $client, $category, $shortDesc, $desc,
                $finalCover, json_encode($finalGallery), $tech, $url,
                $compOn, $featured, $stat, $id
            ]);
            flash("Project #$id updated.");
        } else {
            $slug = admin_slugify($title) . '-' . substr(md5(microtime()), 0, 4);
            db()->prepare(
                'INSERT INTO projects
                  (title, slug, client, category, short_desc, description, cover_image,
                   gallery_json, tech_stack, project_url, completed_on, is_featured, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $title, $slug, $client, $category, $shortDesc, $desc, $cover,
                json_encode($newGallery), $tech, $url, $compOn, $featured, $stat
            ]);
            flash('Project created.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM projects WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Project deleted.');
    } elseif ($act === 'toggle_feature') {
        db()->prepare('UPDATE projects SET is_featured = 1 - is_featured WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Toggled featured.');
    }
    redirect(BASE_URL . '/admin/projects.php' . (isset($_POST['id']) && $act === 'save' ? '?edit=' . (int)$_POST['id'] : ''));
}

$rows = db()->query('SELECT * FROM projects ORDER BY id DESC')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM projects WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$editGallery = [];
if ($edit && !empty($edit['gallery_json'])) {
    $j = json_decode($edit['gallery_json'], true);
    if (is_array($j)) {
        $editGallery = $j;
    }
}
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3><?= $edit ? 'Edit Project #' . (int)$edit['id'] : 'New Project' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="grid grid-2" style="gap:18px">
      <div>
        <label>Title</label>
        <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
        <label>Client</label>
        <input name="client" value="<?= e($edit['client'] ?? '') ?>">
        <label>Category (Web / Mobile / Growth / etc.)</label>
        <input name="category" value="<?= e($edit['category'] ?? '') ?>">
        <label>Tech stack (comma separated)</label>
        <input name="tech_stack" value="<?= e($edit['tech_stack'] ?? '') ?>" placeholder="PHP, MySQL, Vue">
      </div>
      <div>
        <label>Project URL</label>
        <input type="url" name="project_url" value="<?= e($edit['project_url'] ?? '') ?>" placeholder="https://...">
        <label>Completed on</label>
        <input type="date" name="completed_on" value="<?= e($edit['completed_on'] ?? '') ?>">
        <label style="margin-top:14px;display:flex;align-items:center;gap:8px">
          <input type="checkbox" name="is_featured" value="1" style="width:auto"
            <?= !empty($edit['is_featured']) ? 'checked' : '' ?>> Featured project
        </label>
        <label>Status</label>
        <select name="status">
          <option value="active"   <?= (($edit['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option>
          <option value="inactive" <?= (($edit['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option>
        </select>
      </div>
    </div>
    <label>Short description (shown in lists)</label>
    <textarea name="short_desc" rows="2"><?= e($edit['short_desc'] ?? '') ?></textarea>
    <label>Full description</label>
    <textarea name="description" rows="6"><?= e($edit['description'] ?? '') ?></textarea>

    <label>Cover image <?= $edit && $edit['cover_image'] ? '(leave empty to keep current)' : '' ?></label>
    <?php if ($edit && $edit['cover_image']): ?>
      <img src="<?= e(upload_url($edit['cover_image'], 'projects')) ?>" style="height:80px;border:1px solid var(--line);margin-bottom:8px">
    <?php endif; ?>
    <input type="file" name="cover_image" accept="image/*">

    <?php if ($editGallery): ?>
      <label>Current gallery (uncheck to remove)</label>
      <div class="flex gap" style="flex-wrap:wrap;margin-bottom:10px">
        <?php foreach ($editGallery as $g): ?>
          <label style="position:relative;cursor:pointer;display:inline-block">
            <input type="checkbox" name="keep_gallery[]" value="<?= e($g) ?>" checked
              style="position:absolute;top:6px;left:6px;width:auto;z-index:2">
            <img src="<?= e(upload_url($g, 'projects')) ?>"
              style="height:80px;width:120px;object-fit:cover;border:1px solid var(--line)">
          </label>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <label>Add gallery images (multiple)</label>
    <input type="file" name="gallery[]" accept="image/*" multiple>

    <button class="btn btn-primary" style="margin-top:14px">
      <?= $edit ? 'Update Project' : 'Create Project' ?>
    </button>
    <?php if ($edit): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/projects.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="table-wrap"><table>
  <tr><th>#</th><th>Cover</th><th>Title</th><th>Client</th><th>Category</th><th>Featured</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td><?php if ($r['cover_image']): ?>
        <img src="<?= e(upload_url($r['cover_image'], 'projects')) ?>" style="height:46px;width:80px;object-fit:cover;border:1px solid var(--line)">
      <?php else: ?><span class="muted">—</span><?php endif; ?></td>
      <td><?= e($r['title']) ?><br>
        <span class="muted mono" style="font-size:.75rem"><?= e($r['slug']) ?></span></td>
      <td class="muted" style="font-size:.85rem"><?= e($r['client'] ?: '—') ?></td>
      <td><span class="pill"><?= e($r['category'] ?: '—') ?></span></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="toggle_feature">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm"><?= $r['is_featured'] ? '★ yes' : '☆ no' ?></button>
        </form>
      </td>
      <td><span class="badge b-<?= $r['status']==='active'?'approved':'failed' ?>"><?= e($r['status']) ?></span></td>
      <td>
        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
        <a class="btn btn-ghost btn-sm" target="_blank" href="<?= BASE_URL ?>/project.php?slug=<?= e($r['slug']) ?>">View</a>
        <form method="post" onsubmit="return confirm('Delete project?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-ghost btn-sm">Del</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">No projects yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

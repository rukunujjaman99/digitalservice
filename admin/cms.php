<?php
$pageTitle = 'CMS / Blog';
$active = 'cms.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

function blog_slug(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'post';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';

    if ($act === 'save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        $stat  = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        if ($title === '') {
            flash('Title required.', 'error');
            redirect(BASE_URL . '/admin/cms.php');
        }

        $imageName = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
                && $_FILES['image']['size'] <= 3 * 1024 * 1024) {
                $imageName = 'blog_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'],
                    __DIR__ . '/../uploads/blogs/' . $imageName)) {
                    $imageName = null;
                }
            } else {
                flash('Invalid image (jpg/png/webp/gif ≤3MB).', 'error');
            }
        }

        if ($id > 0) {
            $st = db()->prepare('SELECT slug,image FROM blogs WHERE id=?');
            $st->execute([$id]);
            $old = $st->fetch();
            $img = $imageName ?: ($old['image'] ?? null);
            db()->prepare(
                'UPDATE blogs SET title=?, body=?, image=?, status=? WHERE id=?'
            )->execute([$title, $body, $img, $stat, $id]);
            flash("Post #$id updated.");
        } else {
            $slug = blog_slug($title) . '-' . substr(md5(microtime()), 0, 4);
            db()->prepare(
                'INSERT INTO blogs (title,slug,body,image,status) VALUES (?,?,?,?,?)'
            )->execute([$title, $slug, $body, $imageName, $stat]);
            flash('Post created.');
        }
        redirect(BASE_URL . '/admin/cms.php');
    }

    if ($act === 'del') {
        db()->prepare('DELETE FROM blogs WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Post deleted.');
        redirect(BASE_URL . '/admin/cms.php');
    }

    if ($act === 'toggle') {
        $bid = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT status FROM blogs WHERE id=?');
        $st->execute([$bid]);
        $new = $st->fetchColumn() === 'published' ? 'draft' : 'published';
        db()->prepare('UPDATE blogs SET status=? WHERE id=?')->execute([$new, $bid]);
        flash("Post #$bid set to $new.");
        redirect(BASE_URL . '/admin/cms.php');
    }
}

$posts = db()->query('SELECT * FROM blogs ORDER BY id DESC')->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM blogs WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-2">
  <h3><?= $edit ? 'Edit Post #' . (int)$edit['id'] : 'New Blog Post' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label>Title</label>
    <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
    <label>Body</label>
    <textarea name="body" rows="8"><?= e($edit['body'] ?? '') ?></textarea>
    <label>Featured image <?= $edit && $edit['image'] ? '(leave empty to keep current)' : '' ?></label>
    <input type="file" name="image" accept="image/*">
    <label>Status</label>
    <select name="status">
      <option value="published" <?= (($edit['status'] ?? 'published')==='published')?'selected':'' ?>>Published</option>
      <option value="draft"     <?= (($edit['status'] ?? '')==='draft')?'selected':'' ?>>Draft</option>
    </select>
    <button class="btn btn-primary" style="margin-top:14px">
      <?= $edit ? 'Update Post' : 'Publish Post' ?>
    </button>
    <?php if ($edit): ?>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/cms.php">Cancel</a>
    <?php endif; ?>
  </form>
</div>

<h3>All Posts</h3>
<div class="table-wrap"><table>
  <tr><th>ID</th><th>Title</th><th>Slug</th><th>Status</th><th>Date</th><th>Actions</th></tr>
  <?php foreach ($posts as $p): ?>
    <tr>
      <td class="mono"><?= (int)$p['id'] ?></td>
      <td><?= e($p['title']) ?></td>
      <td class="mono muted" style="font-size:.8rem"><?= e($p['slug']) ?></td>
      <td><span class="badge b-<?= $p['status']==='published'?'approved':'pending' ?>"><?= e($p['status']) ?></span></td>
      <td class="muted mono" style="font-size:.8rem"><?= e($p['created_at']) ?></td>
      <td>
        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$p['id'] ?>">Edit</a>
        <a class="btn btn-ghost btn-sm" target="_blank"
           href="<?= BASE_URL ?>/blog.php?slug=<?= e($p['slug']) ?>">View</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="toggle">
          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-ghost btn-sm"><?= $p['status']==='published'?'Unpublish':'Publish' ?></button>
        </form>
        <form method="post" onsubmit="return confirm('Delete post?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-ghost btn-sm">Del</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
    <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">No posts yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

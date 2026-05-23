<?php
$pageTitle = 'Page Settings';
$active = 'pages.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id       = (int) ($_POST['id'] ?? 0);
        $slug     = trim($_POST['slug'] ?? '');
        $title    = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $body     = (string) ($_POST['body_html'] ?? '');
        $status   = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($title === '' || $slug === '') {
            flash('Title and slug are required.', 'error');
            redirect(BASE_URL . '/admin/pages.php' . ($id ? '?edit=' . $id : ''));
        }
        $slug = admin_slugify($slug);

        $cover = admin_upload_image('cover_image', 'media', 'page');

        if ($id > 0) {
            $st = db()->prepare('SELECT cover_image FROM pages WHERE id=?');
            $st->execute([$id]);
            $oldCover = $st->fetchColumn();
            $final = $cover ?: ($oldCover ?: null);
            if (isset($_POST['clear_cover'])) {
                $final = null;
            }
            db()->prepare(
                'UPDATE pages
                    SET slug=?, title=?, subtitle=?, body_html=?, cover_image=?, status=?
                  WHERE id=?'
            )->execute([$slug, $title, $subtitle, $body, $final, $status, $id]);
            flash("Page #$id saved.");
            redirect(BASE_URL . '/admin/pages.php?edit=' . $id);
        } else {
            try {
                db()->prepare(
                    'INSERT INTO pages (slug, title, subtitle, body_html, cover_image, status)
                     VALUES (?,?,?,?,?,?)'
                )->execute([$slug, $title, $subtitle, $body, $cover, $status]);
                $id = (int) db()->lastInsertId();
                flash('Page created.');
                redirect(BASE_URL . '/admin/pages.php?edit=' . $id);
            } catch (Throwable $ex) {
                flash('Could not create — slug may already exist.', 'error');
            }
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM pages WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Page deleted.');
    }
    redirect(BASE_URL . '/admin/pages.php');
}

$rows = db()->query('SELECT * FROM pages ORDER BY slug')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM pages WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/_layout_top.php';
?>
<?php if ($edit !== null || isset($_GET['new'])): ?>
  <a href="<?= BASE_URL ?>/admin/pages.php" class="btn btn-ghost btn-sm mb-2">← Back to all pages</a>
  <div class="card">
    <h3><?= $edit ? 'Edit Page' : 'New Page' ?>
      <?php if ($edit): ?>
        <a class="btn btn-ghost btn-sm" target="_blank"
           href="<?= BASE_URL ?>/page.php?slug=<?= e($edit['slug']) ?>"
           style="float:right">View live →</a>
      <?php endif; ?>
    </h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="save">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>

      <div class="grid grid-2" style="gap:18px">
        <div>
          <label>Title</label>
          <input name="title" value="<?= e($edit['title'] ?? '') ?>" required>
        </div>
        <div>
          <label>Slug (URL — lowercase, dashes only)</label>
          <input name="slug" value="<?= e($edit['slug'] ?? '') ?>" required
                 placeholder="about | contact | terms | …" pattern="[a-z0-9-]+">
        </div>
      </div>

      <label>Subtitle (shown below the title)</label>
      <input name="subtitle" value="<?= e($edit['subtitle'] ?? '') ?>"
             placeholder="A short tagline for this page (optional)">

      <label>Cover image (optional)</label>
      <?php if ($edit && !empty($edit['cover_image'])): ?>
        <img src="<?= e(upload_url($edit['cover_image'], 'media')) ?>"
             style="height:80px;border:1px solid var(--line);margin-bottom:8px">
        <label style="display:flex;align-items:center;gap:6px;font-size:.8rem">
          <input type="checkbox" name="clear_cover" value="1" style="width:auto"> Remove current cover
        </label>
      <?php endif; ?>
      <input type="file" name="cover_image" accept="image/*">

      <label style="margin-top:14px">Body content (rich text)</label>
      <textarea name="body_html" id="bodyHtml" rows="20"><?= e($edit['body_html'] ?? '') ?></textarea>

      <div class="flex gap" style="margin-top:14px">
        <div style="flex:1">
          <label>Status</label>
          <select name="status">
            <option value="active"   <?= (($edit['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option>
            <option value="inactive" <?= (($edit['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option>
          </select>
        </div>
      </div>

      <div class="flex gap" style="margin-top:18px">
        <button class="btn btn-primary"><?= $edit ? 'Save page' : 'Create page' ?></button>
        <?php if ($edit): ?>
          <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/pages.php">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- TinyMCE (free, CDN-hosted, no API key needed for the community build) -->
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
  <script>
    tinymce.init({
      selector: '#bodyHtml',
      plugins: 'lists link autolink code table image',
      toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image table | code',
      menubar: false,
      branding: false,
      promotion: false,
      height: 480,
      skin: 'oxide-dark',
      content_css: 'dark',
      content_style: "body{font-family:'Inter',sans-serif;font-size:15px;line-height:1.6}"
    });
  </script>

<?php else: ?>
  <div class="flex gap mb-3" style="justify-content:space-between;align-items:center">
    <p class="muted" style="margin:0">Each row below is a static page on the public site. Edit content with the WYSIWYG editor — formatting, links, images all supported.</p>
    <a class="btn btn-primary" href="?new=1">+ New page</a>
  </div>

  <div class="table-wrap"><table>
    <tr><th>#</th><th>Slug</th><th>Title</th><th>Last updated</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= (int)$r['id'] ?></td>
        <td class="mono"><code>/<?= e($r['slug']) ?></code></td>
        <td><?= e($r['title']) ?>
          <?php if ($r['subtitle']): ?>
            <br><span class="muted" style="font-size:.78rem"><?= e(mb_strimwidth($r['subtitle'], 0, 70, '…')) ?></span>
          <?php endif; ?>
        </td>
        <td class="mono" style="font-size:.8rem"><?= e(date('Y-m-d H:i', strtotime($r['updated_at']))) ?></td>
        <td><span class="badge b-<?= $r['status']==='active'?'approved':'failed' ?>"><?= e($r['status']) ?></span></td>
        <td>
          <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
          <a class="btn btn-ghost btn-sm" target="_blank"
             href="<?= BASE_URL ?>/page.php?slug=<?= e($r['slug']) ?>">View</a>
          <form method="post" onsubmit="return confirm('Delete this page?')" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="act" value="del">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-ghost btn-sm">Del</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">No pages yet — click "+ New page".</td></tr>
    <?php endif; ?>
  </table></div>
<?php endif; ?>

<?php include __DIR__ . '/_layout_bottom.php'; ?>

<?php
$pageTitle = 'Media Library';
$active = 'media.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/_helpers.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'upload') {
        $saved = admin_upload_multi('files[]', 'media', 'media');
        if ($saved) {
            flash(count($saved) . ' file(s) uploaded.');
        } else {
            flash('No files uploaded (check size/type).', 'error');
        }
    } elseif ($act === 'del') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT filename FROM media WHERE id=?');
        $st->execute([$id]);
        $fn = $st->fetchColumn();
        if ($fn) {
            $path = __DIR__ . '/../uploads/media/' . $fn;
            if (is_file($path)) {
                @unlink($path);
            }
            db()->prepare('DELETE FROM media WHERE id=?')->execute([$id]);
            flash('Deleted.');
        }
    } elseif ($act === 'alt') {
        $id = (int) ($_POST['id'] ?? 0);
        $alt = trim($_POST['alt_text'] ?? '');
        db()->prepare('UPDATE media SET alt_text=? WHERE id=?')->execute([$alt, $id]);
        flash('Alt text saved.');
    }
    redirect(BASE_URL . '/admin/media.php');
}

$rows = db()->query('SELECT * FROM media ORDER BY id DESC LIMIT 200')->fetchAll();
$tot = db()->query('SELECT COUNT(*) n, COALESCE(SUM(size_bytes),0) sz FROM media')->fetch();

include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3>Upload to library</h3>
  <p class="muted">Files saved here can be referenced anywhere by URL. Max 5MB each.</p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="upload">
    <input type="file" name="files[]" multiple accept="image/*" required>
    <button class="btn btn-primary" style="margin-top:10px">Upload</button>
  </form>
</div>

<div class="grid grid-2 mb-3">
  <div class="stat"><div class="n"><?= (int)$tot['n'] ?></div><div class="l">Files</div></div>
  <div class="stat"><div class="n"><?= number_format(($tot['sz'] ?? 0) / 1024 / 1024, 1) ?> MB</div><div class="l">Total size</div></div>
</div>

<div class="grid grid-4" style="gap:14px">
  <?php foreach ($rows as $m):
    $url = upload_url($m['filename'], 'media'); ?>
    <div style="border:1px solid var(--line);background:var(--panel);padding:10px">
      <img src="<?= e($url) ?>" style="width:100%;height:140px;object-fit:cover;border:1px solid var(--line);cursor:pointer"
        data-lightbox="<?= e($url) ?>">
      <div class="muted mono" style="font-size:.7rem;margin-top:8px;word-break:break-all">
        <?= e($m['filename']) ?>
      </div>
      <div class="muted" style="font-size:.7rem">
        <?= e($m['width'] ?: '?') ?>×<?= e($m['height'] ?: '?') ?> · <?= number_format($m['size_bytes'] / 1024, 0) ?> KB
      </div>
      <form method="post" class="flex gap" style="margin-top:8px">
        <?= csrf_field() ?>
        <input type="hidden" name="act" value="alt">
        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <input name="alt_text" value="<?= e($m['alt_text'] ?? '') ?>" placeholder="alt"
          style="font-size:.75rem;padding:4px">
        <button class="btn btn-ghost btn-sm">Save</button>
      </form>
      <div class="flex gap" style="margin-top:6px">
        <button class="btn btn-ghost btn-sm copy" data-clip="<?= e($url) ?>" style="font-size:.7rem">Copy URL</button>
        <form method="post" onsubmit="return confirm('Delete file?')" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="act" value="del">
          <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="btn btn-ghost btn-sm" style="font-size:.7rem;color:var(--danger)">Del</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <p class="muted" style="text-align:center;padding:30px;grid-column:1/-1">No files yet — upload some above.</p>
  <?php endif; ?>
</div>

<div id="lightbox" class="lightbox"><img alt=""></div>
<script>
document.querySelectorAll('.copy').forEach(function(b){
  b.addEventListener('click', function(){
    navigator.clipboard.writeText(b.dataset.clip).then(function(){
      var old = b.textContent; b.textContent = 'Copied!';
      setTimeout(function(){ b.textContent = old; }, 1200);
    });
  });
});
</script>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

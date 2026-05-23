<?php
$pageTitle = 'FAQs';
$active = 'faqs.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id   = (int) ($_POST['id'] ?? 0);
        $q    = trim($_POST['question'] ?? '');
        $a    = trim($_POST['answer'] ?? '');
        $sort = (int) ($_POST['sort_order'] ?? 0);
        $stat = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($q === '' || $a === '') {
            flash('Question and answer required.', 'error');
            redirect(BASE_URL . '/admin/faqs.php');
        }
        if ($id > 0) {
            db()->prepare(
                'UPDATE faqs SET question=?, answer=?, sort_order=?, status=? WHERE id=?'
            )->execute([$q, $a, $sort, $stat, $id]);
            flash("FAQ #$id updated.");
        } else {
            db()->prepare(
                'INSERT INTO faqs (question, answer, sort_order, status) VALUES (?,?,?,?)'
            )->execute([$q, $a, $sort, $stat]);
            flash('FAQ created.');
        }
    } elseif ($act === 'del') {
        db()->prepare('DELETE FROM faqs WHERE id=?')
            ->execute([(int) ($_POST['id'] ?? 0)]);
        flash('FAQ deleted.');
    }
    redirect(BASE_URL . '/admin/faqs.php');
}

$rows = db()->query('SELECT * FROM faqs ORDER BY sort_order, id')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM faqs WHERE id=?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/_layout_top.php';
?>
<div class="card mb-3">
  <h3><?= $edit ? 'Edit FAQ #' . (int)$edit['id'] : 'New FAQ' ?></h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label>Question</label>
    <input name="question" value="<?= e($edit['question'] ?? '') ?>" required>
    <label>Answer</label>
    <textarea name="answer" rows="5" required><?= e($edit['answer'] ?? '') ?></textarea>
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
    <?php if ($edit): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/faqs.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="table-wrap"><table>
  <tr><th>#</th><th>Question</th><th>Sort</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="mono"><?= (int)$r['id'] ?></td>
      <td><?= e($r['question']) ?><br>
        <span class="muted" style="font-size:.8rem"><?= e(mb_strimwidth($r['answer'], 0, 110, '…')) ?></span></td>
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
    <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">No FAQs yet.</td></tr>
  <?php endif; ?>
</table></div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

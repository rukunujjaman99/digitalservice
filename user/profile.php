<?php
$pageTitle = 'My Profile';
$active = 'profile.php';
require_once __DIR__ . '/../includes/functions.php';
$U = require_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['act'] ?? '') === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (mb_strlen($name) >= 2) {
            db()->prepare('UPDATE users SET name=?, phone=? WHERE id=?')
                ->execute([$name, $phone, $U['id']]);
            flash('Profile updated.');
        } else {
            flash('Name is too short.', 'error');
        }
        redirect(BASE_URL . '/user/profile.php');
    }
    if (($_POST['act'] ?? '') === 'pass') {
        $cur = $_POST['cur'] ?? '';
        $new = $_POST['new'] ?? '';
        if (!password_verify($cur, $U['password'])) {
            flash('Current password is incorrect.', 'error');
        } elseif (strlen($new) < 6) {
            flash('New password must be at least 6 characters.', 'error');
        } else {
            db()->prepare('UPDATE users SET password=? WHERE id=?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $U['id']]);
            flash('Password changed.');
        }
        redirect(BASE_URL . '/user/profile.php');
    }
}
include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2">
  <div class="card">
    <div class="tag">// account details</div>
    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="profile">
      <label>Full name</label>
      <input name="name" value="<?= e($U['name']) ?>" required>
      <label>Email (read-only)</label>
      <input value="<?= e($U['email']) ?>" disabled>
      <label>Phone</label>
      <input name="phone" value="<?= e($U['phone']) ?>">
      <button class="btn btn-primary btn-block mt-3">Save changes</button>
    </form>
  </div>
  <div class="card">
    <div class="tag">// change password</div>
    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="pass">
      <label>Current password</label>
      <input type="password" name="cur" required>
      <label>New password</label>
      <input type="password" name="new" required>
      <button class="btn btn-primary btn-block mt-3">Update password</button>
    </form>
    <p class="muted mt-3">Member since <?= date('M j, Y', strtotime($U['created_at'])) ?><br>
       Referral code: <b class="mono" style="color:var(--accent)"><?= e($U['referral_code']) ?></b></p>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

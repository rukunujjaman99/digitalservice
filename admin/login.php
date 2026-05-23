<?php
require_once __DIR__ . '/../includes/functions.php';
if (current_admin()) redirect(BASE_URL . '/admin/dashboard.php');
$pageTitle = 'Admin Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $st = db()->prepare('SELECT * FROM admins WHERE email=?');
    $st->execute([$email]);
    $a = $st->fetch();
    if ($a && $a['lock_until'] && strtotime($a['lock_until']) > time()) {
        $error = 'Locked. Try again later.';
    } elseif ($a && password_verify($pass, $a['password'])) {
        db()->prepare('UPDATE admins SET failed_logins=0, lock_until=NULL WHERE id=?')->execute([$a['id']]);
        $_SESSION['aid'] = (int) $a['id'];
        session_regenerate_id(true);
        redirect(BASE_URL . '/admin/dashboard.php');
    } else {
        if ($a) {
            $f = (int)$a['failed_logins'] + 1;
            $lk = $f >= 5 ? date('Y-m-d H:i:s', time()+900) : null;
            db()->prepare('UPDATE admins SET failed_logins=?, lock_until=? WHERE id=?')->execute([$f,$lk,$a['id']]);
        }
        $error = 'Invalid credentials.';
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — SoftBiz</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"></head><body>
<div class="form-wrap">
  <span class="tag">// admin access</span>
  <h2 class="mt-1">Control Panel</h2>
  <p class="muted">Demo: admin@softbiz.test / Admin@123</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><input type="password" name="password" required>
    <button class="btn btn-primary btn-block mt-3">Sign in</button>
  </form>
  <p class="muted mt-2"><a href="<?= BASE_URL ?>/index.php">← Back to site</a></p>
</div></body></html>

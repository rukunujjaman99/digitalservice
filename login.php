<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Login';

if (current_user()) {
    redirect(BASE_URL . '/user/dashboard.php');
}

$next = $_GET['next'] ?? ($_POST['next'] ?? '/user/dashboard.php');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT * FROM users WHERE email=?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && $u['lock_until'] && strtotime($u['lock_until']) > time()) {
        $error = 'Too many failed attempts. Try again later.';
    } elseif ($u && password_verify($pass, $u['password'])) {
        if ($u['status'] === 'suspended') {
            $error = 'Your account is suspended.';
        } else {
            db()->prepare('UPDATE users SET failed_logins=0, lock_until=NULL WHERE id=?')
                ->execute([$u['id']]);
            $_SESSION['uid'] = (int) $u['id'];
            session_regenerate_id(true);
            $safe = (strpos($next, '/') === 0) ? $next : '/user/dashboard.php';
            redirect(BASE_URL . $safe);
        }
    } else {
        if ($u) {
            $fails = (int) $u['failed_logins'] + 1;
            $lock  = $fails >= 5 ? date('Y-m-d H:i:s', time() + 900) : null; // 15-min lock
            db()->prepare('UPDATE users SET failed_logins=?, lock_until=? WHERE id=?')
                ->execute([$fails, $lock, $u['id']]);
        }
        $error = 'Invalid email or password.';
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="form-wrap">
  <span class="tag">// user login</span>
  <h2 class="mt-1">Welcome back</h2>
  <p class="muted">Demo: user@softbiz.test / User@123</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Email</label>
    <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>Password</label>
    <input type="password" name="password" required>
    <button class="btn btn-primary btn-block mt-3">Log in</button>
  </form>
  <p class="muted mt-2">
    <a href="<?= BASE_URL ?>/forgot-password.php">Forgot password?</a> ·
    <a href="<?= BASE_URL ?>/register.php">Create account</a>
  </p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

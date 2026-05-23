<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Forgot Password';
$msg = ''; $token = $_GET['token'] ?? '';

if ($token) {
    // Reset stage
    $st = db()->prepare('SELECT * FROM users WHERE reset_token=? AND reset_expires > NOW()');
    $st->execute([$token]);
    $u = $st->fetch();
    if (!$u) {
        $msg = '<div class="alert alert-danger">Reset link is invalid or expired.</div>';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $p = $_POST['password'] ?? '';
        if (strlen($p) < 6) {
            $msg = '<div class="alert alert-danger">Password too short.</div>';
        } else {
            db()->prepare('UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?')
                ->execute([password_hash($p, PASSWORD_BCRYPT), $u['id']]);
            flash('Password updated. You can log in now.');
            redirect(BASE_URL . '/login.php');
        }
    }
    include __DIR__ . '/includes/header.php';
    echo '<div class="form-wrap"><span class="tag">// reset password</span><h2 class="mt-1">Set a new password</h2>'.$msg;
    if ($u) {
        echo '<form method="post">'.csrf_field().'<label>New password</label><input type="password" name="password" required><button class="btn btn-primary btn-block mt-3">Update password</button></form>';
    }
    echo '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = db()->prepare('SELECT id FROM users WHERE email=?');
    $st->execute([$email]);
    $id = $st->fetchColumn();
    if ($id) {
        $tok = bin2hex(random_bytes(24));
        db()->prepare('UPDATE users SET reset_token=?, reset_expires=? WHERE id=?')
            ->execute([$tok, date('Y-m-d H:i:s', time()+3600), $id]);
        // In production: email this link. For the demo we display it.
        $link = BASE_URL . '/forgot-password.php?token=' . $tok;
        $msg = '<div class="alert alert-info">Reset link generated (would be emailed in production):<br><a href="'.$link.'">'.e($link).'</a></div>';
    } else {
        $msg = '<div class="alert alert-info">If that email exists, a reset link has been sent.</div>';
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="form-wrap">
  <span class="tag">// recover access</span>
  <h2 class="mt-1">Forgot password</h2>
  <p class="muted">Enter your email to receive a reset link.</p>
  <?= $msg ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email</label>
    <input type="email" name="email" required>
    <button class="btn btn-primary btn-block mt-3">Send reset link</button>
  </form>
  <p class="muted mt-2"><a href="<?= BASE_URL ?>/login.php">Back to login</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

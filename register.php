<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Register';

if (current_user()) {
    redirect(BASE_URL . '/user/dashboard.php');
}

$prefRef = trim($_GET['ref'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $ref   = strtoupper(trim($_POST['ref'] ?? ''));

    if (mb_strlen($name) < 2)               $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 6)                  $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2)                   $errors[] = 'Passwords do not match.';

    // Duplicate email check
    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE email=?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // Resolve referrer (optional)
    $referrerId = null;
    if (!$errors && $ref !== '') {
        $st = db()->prepare('SELECT id FROM users WHERE referral_code=?');
        $st->execute([$ref]);
        $rid = $st->fetchColumn();
        if ($rid) {
            $referrerId = (int) $rid;
        } else {
            $errors[] = 'Invalid referral code.';
        }
    }

    if (!$errors) {
        $ip   = client_ip();
        $code = gen_referral_code();
        $hash = password_hash($pass, PASSWORD_BCRYPT);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'INSERT INTO users (name,email,phone,password,referral_code,referred_by,signup_ip)
                 VALUES (?,?,?,?,?,?,?)'
            );
            $st->execute([$name, $email, $phone, $hash, $code, $referrerId, $ip]);
            $newId = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Try again.';
        }

        if (!$errors) {
            if ($referrerId) {
                award_referral($referrerId, $newId, $ip);
            }
            // Welcome bonus (admin-configurable amount, 0 disables)
            $bonus = award_signup_bonus($newId);
            $welcomeMsg = 'Welcome to ' . setting('site_name', APP_NAME) . '! Your referral code is ' . $code;
            if ($bonus > 0) {
                $welcomeMsg .= " — you've also been credited with $bonus welcome points.";
            }
            notify($newId, $welcomeMsg);
            $_SESSION['uid'] = $newId;
            session_regenerate_id(true);
            flash($bonus > 0
                ? "Account created. Welcome aboard! You've received $bonus bonus points."
                : 'Account created. Welcome aboard!');
            redirect(BASE_URL . '/user/dashboard.php');
        }
    }
}
include __DIR__ . '/includes/header.php';
$signupBonus = (int) (all_settings()['signup_bonus_points'] ?? 0);
?>
<div class="form-wrap">
  <span class="tag">// create account</span>
  <h2 class="mt-1">Join SoftBiz</h2>
  <p class="muted">Earn points the moment your referrals sign up.</p>
  <?php if ($signupBonus > 0): ?>
    <div class="alert alert-success" style="font-size:.95rem;display:flex;align-items:center;gap:10px">
      <span style="font-size:1.4rem">🎁</span>
      <span><strong><?= $signupBonus ?> welcome points</strong> are waiting for you — instant credit at sign-up.</span>
    </div>
  <?php endif; ?>
  <?php foreach ($errors as $er): ?>
    <div class="alert alert-danger"><?= e($er) ?></div>
  <?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Full name</label>
    <input name="name" required value="<?= e($_POST['name'] ?? '') ?>">
    <label>Email</label>
    <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>Phone (optional)</label>
    <input name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
    <label>Password</label>
    <input type="password" name="password" required>
    <label>Confirm password</label>
    <input type="password" name="password2" required>
    <label>Referral code (optional)</label>
    <input name="ref" value="<?= e($_POST['ref'] ?? $prefRef) ?>" placeholder="SOFTXXXX">
    <button class="btn btn-primary btn-block mt-3">Create account</button>
  </form>
  <p class="muted mt-2">Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

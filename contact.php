<?php
$pageKey = 'contact';
$pageTitle = 'Contact';
require_once __DIR__ . '/includes/functions.php';
$page = get_page('contact');
$S = all_settings();
$prefillSvc = trim($_GET['service'] ?? '');
include __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <div class="page-hero reveal">
      <span class="kicker">Contact</span>
      <h1><?= e($page['title'] ?? 'Get in touch') ?></h1>
      <?php if (!empty($page['subtitle'])): ?>
        <p class="lead"><?= e($page['subtitle']) ?></p>
      <?php endif; ?>
    </div>

    <div class="grid grid-2" style="gap:48px;align-items:start">
      <article class="page-body reveal">
        <?= safe_html($page['body_html'] ?? '') ?>
      </article>

      <div class="card reveal" style="position:sticky;top:96px">
        <h3 style="margin-top:0">Send us a message</h3>
        <form method="post" action="<?= BASE_URL ?>/contact.php">
          <?= csrf_field() ?>
          <label>Your name</label>
          <input name="name" required>
          <label>Email</label>
          <input type="email" name="email" required>
          <label>Service of interest</label>
          <input name="service" value="<?= e($prefillSvc) ?>" placeholder="What can we help with?">
          <label>Message</label>
          <textarea name="message" rows="5" required></textarea>
          <button class="btn btn-primary btn-block mt-2">Send message</button>
        </form>
        <p class="muted" style="font-size:.8rem;margin-top:14px;text-align:center">
          Or email us at <?= e($S['contact_email'] ?? 'support@softbiz.test') ?>
        </p>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

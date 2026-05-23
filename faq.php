<?php
$pageKey = 'faq';
$pageTitle = 'FAQ';
require_once __DIR__ . '/includes/functions.php';
$faqs = safe_query("SELECT * FROM faqs WHERE status='active' ORDER BY sort_order, id");
include __DIR__ . '/includes/header.php';
?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('faq_tag','FAQ')) ?></span>
    <h2><?= e(content('faq_title','Frequently asked questions.')) ?></h2>
    <p><?= e(content('faq_sub','Can\'t find what you\'re looking for?')) ?> <a href="<?= BASE_URL ?>/contact.php">Send us a note</a>.</p>
  </div>
  <div class="acc-group reveal" style="max-width:820px;margin:0 auto">
    <?php if (!$faqs): ?>
      <p class="muted" style="text-align:center">No FAQs published yet.</p>
    <?php else: ?>
      <?php foreach ($faqs as $i => $f): ?>
        <details class="acc"<?= $i === 0 ? ' open' : '' ?>>
          <summary><?= e($f['question']) ?></summary>
          <div class="body"><?= nl2br(e($f['answer'])) ?></div>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

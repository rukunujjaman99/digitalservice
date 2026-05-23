<?php
$S = all_settings();
$footerCols = [];
// Group footer menu items into columns of ~4 each
$fm = menu_items('footer');
$col1 = array_slice($fm, 0, 4);
$col2 = array_slice($fm, 4);
?>
<footer>
  <div class="container">
    <div style="max-width:320px">
      <div class="brand" style="font-size:1.4rem">
        <?php
          $lt = $S['logo_text'] ?? ($S['site_name'] ?? 'SoftBiz');
          $half = (int) ceil(mb_strlen($lt) / 2);
          echo e(mb_substr($lt, 0, $half)) . '<b>' . e(mb_substr($lt, $half)) . '</b>';
        ?>
      </div>
      <p class="muted mt-1"><?= e($S['footer_about'] ?? '') ?></p>
      <div class="flex gap mt-2" style="flex-wrap:wrap">
        <?php foreach (['facebook'=>'Fb','twitter'=>'Tw','linkedin'=>'In','instagram'=>'Ig','youtube'=>'Yt'] as $k=>$lbl):
          $url = $S['social_' . $k] ?? '';
          if ($url === '') continue; ?>
          <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="social-ic"
             title="<?= e(ucfirst($k)) ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <div class="tag mb-2">Company</div>
      <?php foreach ($col1 as $mi): ?>
        <a href="<?= BASE_URL . e($mi['url']) ?>"><?= e($mi['label']) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <div class="tag mb-2">More</div>
      <?php foreach ($col2 as $mi): ?>
        <a href="<?= BASE_URL . e($mi['url']) ?>"><?= e($mi['label']) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <div class="tag mb-2">Reach Us</div>
      <p class="muted">
        <?= e($S['contact_email'] ?? '') ?><br>
        <?= e($S['contact_phone'] ?? '') ?><br>
        Dhaka, Bangladesh
      </p>
    </div>
  </div>
  <div class="container mt-3 muted" style="font-size:.8rem;border-top:1px solid var(--line);padding-top:24px">
    <?= e($S['footer_copyright'] ?? ('© ' . date('Y') . ' ' . ($S['site_name'] ?? 'SoftBiz') . '.')) ?>
  </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script src="<?= BASE_URL ?>/assets/js/interactive.js"></script>
</body>
</html>

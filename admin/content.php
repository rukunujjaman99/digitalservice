<?php
$pageTitle = 'Site Content';
$active = 'content.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $values = $_POST['c'] ?? [];
        if (is_array($values)) {
            $upd = db()->prepare(
                'INSERT INTO site_content (ckey, cvalue, label, section) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE cvalue = VALUES(cvalue)'
            );
            foreach ($values as $k => $v) {
                $k = trim((string) $k);
                if ($k === '') continue;
                /* Defensive: re-fetch label/section from the DB so the admin form
                 * cannot rewrite metadata. */
                $meta = db()->prepare('SELECT label, section FROM site_content WHERE ckey=?');
                $meta->execute([$k]);
                $m = $meta->fetch();
                $label = $m ? $m['label'] : null;
                $section = $m ? $m['section'] : null;
                $upd->execute([$k, (string) $v, $label, $section]);
            }
            flash('Site content saved.');
        }
    } elseif ($act === 'reset_section') {
        /* Reset a single section to defaults by deleting its rows; re-running
         * upgrade_v4.sql will re-seed them. */
        $section = trim($_POST['section'] ?? '');
        if ($section !== '') {
            db()->prepare('DELETE FROM site_content WHERE section=?')->execute([$section]);
            flash('Section reset — re-import upgrade_v4.sql to re-seed defaults.', 'info');
        }
    }
    redirect(BASE_URL . '/admin/content.php' . (!empty($_POST['anchor']) ? '#' . urlencode($_POST['anchor']) : ''));
}

/* Load all content grouped by section */
$rows = db()->query('SELECT * FROM site_content ORDER BY section, ckey')->fetchAll();
$grouped = [];
foreach ($rows as $r) {
    $sec = $r['section'] ?? 'other';
    $grouped[$sec][] = $r;
}

/* Friendly section names */
$sectionLabels = [
    'home_about'        => 'Home — About teaser',
    'home_services'     => 'Home — Services section',
    'home_why'          => 'Home — Why choose us',
    'home_projects'     => 'Home — Projects section',
    'home_testimonials' => 'Home — Testimonials',
    'home_faq'          => 'Home — FAQ',
    'home_cta'          => 'Home — Final CTA card',
    'counters'          => 'Counter strip labels',
    'services_page'     => 'Services page header',
    'portfolio_page'    => 'Portfolio page header',
    'pricing_page'      => 'Pricing page header',
    'faq_page'          => 'FAQ page header',
];

include __DIR__ . '/_layout_top.php';
?>
<p class="muted" style="margin-top:-6px">
  Every heading, sub-heading and CTA on the public site is editable below.
  Use the <strong>Pages (WYSIWYG)</strong> module for long-form content
  like About/Privacy/Terms.
</p>

<!-- Quick jump nav -->
<div class="content-nav reveal">
  <?php foreach ($grouped as $sec => $_): ?>
    <a href="#sec-<?= e($sec) ?>"><?= e($sectionLabels[$sec] ?? $sec) ?></a>
  <?php endforeach; ?>
</div>

<form method="post" id="contentForm">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="save">
  <input type="hidden" name="anchor" id="anchor" value="">

  <?php foreach ($grouped as $sec => $items): ?>
    <div class="card content-block reveal" id="sec-<?= e($sec) ?>">
      <div class="content-header">
        <h3><?= e($sectionLabels[$sec] ?? ucwords(str_replace('_',' ', $sec))) ?></h3>
        <a class="btn btn-ghost btn-sm" target="_blank"
           href="<?= BASE_URL ?>/<?= e(strpos($sec, 'home_') === 0 || $sec === 'counters' ? 'index.php' : (preg_replace('/_page$/','', $sec) . '.php')) ?>">
          View live →
        </a>
      </div>

      <div class="content-fields">
        <?php foreach ($items as $r):
            $key = $r['ckey'];
            $val = $r['cvalue'];
            $label = $r['label'] ?: $key;
            $multiline = (strlen($val) > 90 || str_contains($val, "\n"));
        ?>
          <div class="content-row">
            <label>
              <?= e($label) ?>
              <span class="content-key">{<?= e($key) ?>}</span>
            </label>
            <?php if ($multiline): ?>
              <textarea name="c[<?= e($key) ?>]" rows="3"><?= e($val) ?></textarea>
            <?php else: ?>
              <input name="c[<?= e($key) ?>]" value="<?= e($val) ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="content-save-bar">
    <button class="btn btn-primary">Save all changes</button>
    <span class="muted" style="font-size:.85rem">Changes apply site-wide immediately.</span>
  </div>
</form>

<script>
  // Remember the section the admin clicked so saving scrolls back there
  document.querySelectorAll('.content-block').forEach(function(b){
    b.addEventListener('focusin', function(){
      document.getElementById('anchor').value = b.id;
    });
  });
</script>
<?php include __DIR__ . '/_layout_bottom.php'; ?>

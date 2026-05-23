<?php
$pageTitle = 'Theme & Fonts';
$active = 'theme.php';
require_once __DIR__ . '/../includes/functions.php';
$A = require_admin();

/* Curated Google Fonts list */
$FONTS = [
    'Inter', 'Space Grotesk', 'Poppins', 'Roboto', 'Open Sans',
    'Manrope', 'DM Sans', 'Plus Jakarta Sans', 'Sora', 'Outfit',
    'Work Sans', 'JetBrains Mono', 'IBM Plex Sans', 'Nunito Sans',
    'Lato', 'Montserrat', 'Raleway', 'Karla',
];

/* The keys we manage on this page */
$KEYS = [
    'theme_primary'        => ['Primary',          'color', '#c6f24e', 'Buttons, links, highlights.'],
    'theme_secondary'      => ['Secondary',        'color', '#7ad4ff', 'Used in gradients and accents.'],
    'theme_accent'         => ['Accent',           'color', '#ff7a59', 'Tertiary accent for badges, alerts.'],
    'theme_bg'             => ['Background',       'color', '#0b0e0d', 'Page background.'],
    'theme_panel'          => ['Panel',            'color', '#13181a', 'Cards and sidebar background.'],
    'theme_ink'            => ['Ink (default)',    'color', '#e9efe5', 'Default text color (fallback).'],
    'theme_heading_color'  => ['Heading Color',    'color', '#e9efe5', 'Color for all H1–H4 headings.'],
    'theme_body_color'     => ['Body Text Color',  'color', '#e9efe5', 'Color for paragraphs and body text.'],
    'theme_muted_color'    => ['Muted Text Color', 'color', '#7a8480', 'Color for captions, meta, helper text.'],
    'theme_link_color'     => ['Link Color',       'color', '#c6f24e', 'Color for hyperlinks in body content.'],
    'theme_font_heading'   => ['Heading Font',     'font',  'Outfit',         'For H1-H4 and brand mark.'],
    'theme_font_body'      => ['Body Font',        'font',  'Inter',          'For paragraphs and UI.'],
    'theme_font_mono'      => ['Monospace Font',   'font',  'JetBrains Mono', 'For code, IDs, prices.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['act'] ?? '';

    if ($act === 'save') {
        $upd = db()->prepare(
            'INSERT INTO settings (skey, svalue) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
        );
        foreach ($KEYS as $k => $meta) {
            if (!array_key_exists($k, $_POST)) {
                continue;
            }
            $v = trim((string) $_POST[$k]);
            if ($meta[1] === 'color') {
                /* Validate hex */
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                    continue;
                }
            } else {
                /* Font: only allow whitelisted families */
                if (!in_array($v, $FONTS, true)) {
                    continue;
                }
            }
            $upd->execute([$k, $v]);
        }
        flash('Theme saved. Public pages will reflect the new look immediately.');
    } elseif ($act === 'reset') {
        $upd = db()->prepare(
            'INSERT INTO settings (skey, svalue) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
        );
        foreach ($KEYS as $k => $meta) {
            $upd->execute([$k, $meta[2]]);
        }
        flash('Theme reset to defaults.');
    }
    redirect(BASE_URL . '/admin/theme.php');
}

$S = all_settings();

/* Current values, falling back to defaults */
$curr = [];
foreach ($KEYS as $k => $meta) {
    $curr[$k] = $S[$k] ?? $meta[2];
}

include __DIR__ . '/_layout_top.php';
?>
<div class="grid grid-2" style="gap:24px;align-items:start">
  <!-- ====== Form ====== -->
  <div class="card">
    <h3>Colors</h3>
    <form method="post" id="themeForm">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="save">

      <?php foreach ($KEYS as $k => $meta):
          if ($meta[1] !== 'color') continue; ?>
        <label style="margin-top:14px"><?= e($meta[0]) ?>
          <span class="muted" style="font-weight:400"> · <?= e($meta[3]) ?></span>
        </label>
        <div class="flex gap" style="align-items:center">
          <input type="color" name="<?= e($k) ?>" value="<?= e($curr[$k]) ?>"
                 data-token="<?= e($k) ?>"
                 style="width:60px;height:40px;padding:0;border:1px solid var(--line);background:none;cursor:pointer">
          <input type="text" value="<?= e($curr[$k]) ?>" data-mirror="<?= e($k) ?>"
                 class="mono" style="flex:1" maxlength="7" pattern="#[0-9a-fA-F]{6}">
        </div>
      <?php endforeach; ?>

      <h3 style="margin-top:24px">Fonts</h3>
      <?php foreach ($KEYS as $k => $meta):
          if ($meta[1] !== 'font') continue; ?>
        <label><?= e($meta[0]) ?>
          <span class="muted" style="font-weight:400"> · <?= e($meta[3]) ?></span>
        </label>
        <select name="<?= e($k) ?>" data-token="<?= e($k) ?>">
          <?php foreach ($FONTS as $f): ?>
            <option value="<?= e($f) ?>" <?= $curr[$k] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endforeach; ?>

      <div class="flex gap" style="margin-top:20px">
        <button class="btn btn-primary">Save Theme</button>
        <button class="btn btn-ghost" formaction="" formmethod="post"
                onclick="this.form.querySelector('[name=act]').value='reset';return confirm('Reset all theme values to defaults?')">
          Reset to defaults
        </button>
      </div>
    </form>
  </div>

  <!-- ====== Live preview ====== -->
  <div>
    <h3>Live Preview</h3>
    <p class="muted" style="font-size:.85rem;margin-bottom:14px">
      Changes here are previewed instantly. They take effect site-wide after you click <strong>Save Theme</strong>.
    </p>
    <div id="previewWrap" style="border:1px solid var(--line);padding:0;overflow:hidden;background:var(--bg-preview)">
      <style id="previewStyle"></style>
      <link id="previewFonts" rel="stylesheet" href="">

      <div style="background:var(--bg-preview);color:var(--body-preview-color);padding:24px;font-family:var(--body-preview),system-ui,sans-serif">
        <div>
          <div style="font-family:var(--head-preview);font-size:1.3rem;font-weight:700;color:var(--heading-preview)">
            Soft<b style="color:var(--primary-preview)">Biz</b>
          </div>
          <h2 style="font-family:var(--head-preview);font-size:1.8rem;letter-spacing:-.02em;margin:.4em 0;color:var(--heading-preview)">
            Engineering, not templates.
          </h2>
        </div>
        <p style="line-height:1.55;color:var(--body-preview-color)">
          The quick brown fox jumps over the lazy dog. This is body text rendered using the body font and color you've selected.
        </p>
        <p style="font-size:.85rem;color:var(--muted-preview);font-style:italic">
          Muted helper text — used for captions, metadata, and timestamps.
        </p>
        <p style="font-size:.9rem">
          Visit our <a style="color:var(--link-preview);text-decoration:underline">documentation</a>
          for setup help, or run <code style="font-family:var(--mono-preview);color:var(--primary-preview);background:rgba(255,255,255,.05);padding:2px 5px">npm install</code> to get started.
        </p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
          <span style="background:var(--primary-preview);color:var(--bg-preview);padding:8px 14px;font-weight:600;font-family:var(--head-preview);font-size:.9rem">
            Primary Button
          </span>
          <span style="background:var(--panel-preview);color:var(--heading-preview);padding:8px 14px;font-family:var(--head-preview);font-size:.9rem;border:1px solid var(--primary-preview)">
            Ghost Button
          </span>
          <span style="background:var(--secondary-preview);color:var(--bg-preview);padding:8px 14px;font-family:var(--head-preview);font-size:.85rem">
            Secondary
          </span>
          <span style="background:var(--accent-preview);color:#fff;padding:8px 14px;font-family:var(--head-preview);font-size:.85rem">
            Accent
          </span>
        </div>
        <div style="background:var(--panel-preview);padding:14px;margin-top:16px;border:1px solid rgba(255,255,255,.06)">
          <div style="font-family:var(--head-preview);font-weight:600;margin-bottom:4px;color:var(--heading-preview)">Card title</div>
          <div style="font-size:.85rem;color:var(--muted-preview)">A preview card on the panel background — used for services, projects and testimonials throughout the site.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  /* Sync color text input <-> picker */
  document.querySelectorAll('input[type=color][data-token]').forEach(function(picker){
    var key = picker.dataset.token;
    var mirror = document.querySelector('input[data-mirror="' + key + '"]');
    picker.addEventListener('input', function(){
      mirror.value = picker.value;
      updatePreview();
    });
    mirror.addEventListener('input', function(){
      if (/^#[0-9a-fA-F]{6}$/.test(mirror.value)) {
        picker.value = mirror.value;
        updatePreview();
      }
    });
  });
  document.querySelectorAll('select[data-token]').forEach(function(sel){
    sel.addEventListener('change', updatePreview);
  });

  function val(name){
    var el = document.querySelector('[name="' + name + '"]');
    return el ? el.value : '';
  }

  var styleEl = document.getElementById('previewStyle');
  var fontsEl = document.getElementById('previewFonts');

  function buildFontsHref(headFam, bodyFam, monoFam){
    var fams = [];
    var seen = {};
    [headFam, bodyFam, monoFam].forEach(function(f){
      if (f && !seen[f]) { seen[f] = 1; fams.push('family=' + f.replace(/ /g, '+') + ':wght@400;500;600;700'); }
    });
    return 'https://fonts.googleapis.com/css2?' + fams.join('&') + '&display=swap';
  }

  function updatePreview(){
    var primary   = val('theme_primary');
    var secondary = val('theme_secondary');
    var accent    = val('theme_accent');
    var bg        = val('theme_bg');
    var panel     = val('theme_panel');
    var ink       = val('theme_ink');
    var heading   = val('theme_heading_color');
    var body      = val('theme_body_color');
    var muted     = val('theme_muted_color');
    var link      = val('theme_link_color');
    var headFont  = val('theme_font_heading');
    var bodyFont  = val('theme_font_body');
    var monoFont  = val('theme_font_mono');

    styleEl.textContent = '#previewWrap{'
      + '--primary-preview:' + primary + ';'
      + '--secondary-preview:' + secondary + ';'
      + '--accent-preview:' + accent + ';'
      + '--bg-preview:' + bg + ';'
      + '--panel-preview:' + panel + ';'
      + '--ink-preview:' + ink + ';'
      + '--heading-preview:' + heading + ';'
      + '--body-preview-color:' + body + ';'
      + '--muted-preview:' + muted + ';'
      + '--link-preview:' + link + ';'
      + '--head-preview:' + headFont + ';'
      + '--body-preview:' + bodyFont + ';'
      + '--mono-preview:' + monoFont + ';'
      + '}';

    fontsEl.href = buildFontsHref(headFont, bodyFont, monoFont);
  }
  updatePreview();
})();
</script>

<?php include __DIR__ . '/_layout_bottom.php'; ?>

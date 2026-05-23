<?php
$pageKey = 'home';
$pageTitle = 'Home';
require_once __DIR__ . '/includes/functions.php';

$S = all_settings();

$slides   = safe_query("SELECT * FROM hero_slides WHERE status='active' ORDER BY sort_order, id");
$svcs     = safe_query("SELECT * FROM services WHERE status='active' AND is_featured=1 ORDER BY id DESC LIMIT 6");
$feats    = safe_query("SELECT * FROM features WHERE status='active' ORDER BY sort_order, id LIMIT 6");
$projects = safe_query("SELECT * FROM projects WHERE status='active' ORDER BY is_featured DESC, id DESC LIMIT 6");
$testis   = safe_query("SELECT * FROM testimonials WHERE status='active' ORDER BY sort_order, id");
$faqs     = safe_query("SELECT * FROM faqs WHERE status='active' ORDER BY sort_order, id LIMIT 6");

$ctUsers    = (int) safe_scalar('SELECT COUNT(*) FROM users');
$ctOrders   = (int) safe_scalar('SELECT COUNT(*) FROM orders');
$ctProjects = (int) safe_scalar('SELECT COUNT(*) FROM projects');
$ctRefs     = (int) safe_scalar("SELECT COUNT(*) FROM referrals WHERE status='approved'");

$signupBonus = (int) ($S['signup_bonus_points'] ?? 0);

include __DIR__ . '/includes/header.php';
?>

<!-- ========== Hero slider ========== -->
<?php if ($slides): ?>
<section class="hero-slider" id="hero">
  <div class="slides">
    <?php foreach ($slides as $sl): ?>
      <div class="hero-slide">
        <div class="container">
          <div class="copy">
            <div class="tag mb-1">Welcome</div>
            <h1><?= e($sl['title']) ?></h1>
            <p class="sub"><?= e($sl['subtitle'] ?? '') ?></p>
            <?php if (!empty($sl['cta_url'])): ?>
              <a class="btn btn-primary" href="<?= BASE_URL . e($sl['cta_url']) ?>">
                <?= e($sl['cta_label'] ?: 'Learn more') ?> →
              </a>
            <?php endif; ?>
          </div>
          <div class="visual <?= empty($sl['image']) ? 'empty' : '' ?>">
            <?php if (!empty($sl['image'])): ?>
              <img src="<?= e(upload_url($sl['image'], 'hero')) ?>" alt="<?= e($sl['title']) ?>">
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
    <div class="arrows">
      <button class="arr-prev" aria-label="Previous">‹</button>
      <button class="arr-next" aria-label="Next">›</button>
    </div>
    <div class="dots"></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- ========== Counter strip ========== -->
<section class="container" style="margin-top:48px">
  <div class="counter-strip reveal">
    <div class="ct"><div class="num" data-count="<?= $ctUsers ?>">0</div><div class="lbl"><?= e(content('counter_users','Happy clients')) ?></div></div>
    <div class="ct"><div class="num" data-count="<?= $ctOrders ?>">0</div><div class="lbl"><?= e(content('counter_orders','Orders processed')) ?></div></div>
    <div class="ct"><div class="num" data-count="<?= $ctProjects ?>">0</div><div class="lbl"><?= e(content('counter_projects','Projects delivered')) ?></div></div>
    <div class="ct"><div class="num" data-count="<?= $ctRefs ?>">0</div><div class="lbl"><?= e(content('counter_referrals','Referrals rewarded')) ?></div></div>
  </div>
</section>

<!-- ========== About teaser ========== -->
<section class="section container">
  <div class="grid grid-2" style="align-items:center;gap:48px">
    <div class="reveal">
      <span class="tag"><?= e(content('home_about_tag','About us')) ?></span>
      <h2 style="margin:.4em 0;font-size:clamp(1.8rem,3.5vw,2.4rem)">
        <?= e(content('home_about_title', e(setting('site_name', 'SoftBiz')) . ' — engineering, not templates.')) ?>
      </h2>
      <p class="muted" style="line-height:1.7"><?= e($S['footer_about'] ?? '') ?></p>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/about.php" style="margin-top:16px"><?= e(content('home_about_cta','More about us →')) ?></a>
    </div>
    <?php if ($feats): ?>
    <div class="reveal" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <?php foreach (array_slice($feats, 0, 4) as $f): ?>
        <div class="feat">
          <div class="ic"><?= e($f['icon'] ?: '▸') ?></div>
          <h3><?= e($f['title']) ?></h3>
          <p><?= e(mb_strimwidth($f['description'] ?? '', 0, 70, '…')) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ========== Services ========== -->
<?php if ($svcs): ?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('home_services_tag','What we do')) ?></span>
    <h2><?= e(content('home_services_title','Services that ship.')) ?></h2>
    <?php $sub = content('home_services_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  </div>
  <div class="grid grid-3">
    <?php foreach ($svcs as $s): ?>
      <article class="card reveal">
        <?php if (!empty($s['image'])): ?>
          <img src="<?= e(upload_url($s['image'], 'services')) ?>" alt="" style="width:100%;height:140px;object-fit:cover;border:1px solid var(--line);margin-bottom:14px">
        <?php endif; ?>
        <h3><?= e($s['title']) ?></h3>
        <p class="muted" style="font-size:.92rem"><?= e(mb_strimwidth($s['description'] ?? '', 0, 110, '…')) ?></p>
        <?php if (current_user()):
            $final = (float) $s['price'] - (float) $s['discount']; ?>
          <div class="price" style="margin-top:10px">৳<?= money($final) ?>
            <?php if ($s['discount'] > 0): ?><small>−৳<?= money($s['discount']) ?> off</small><?php endif; ?>
          </div>
          <a class="btn btn-ghost btn-sm" style="margin-top:10px" href="<?= BASE_URL ?>/service.php?slug=<?= e($s['slug']) ?>">View →</a>
        <?php else: ?>
          <div class="price-mini" style="margin-top:10px"><span class="lock-ic">🔒</span> Login to see price</div>
          <div class="flex gap mt-1">
            <a class="btn btn-primary btn-sm" style="flex:1" href="<?= BASE_URL ?>/login.php?next=<?= urlencode('/service.php?slug=' . $s['slug']) ?>">Login</a>
            <a class="btn btn-ghost btn-sm" style="flex:1" href="<?= BASE_URL ?>/contact.php?service=<?= urlencode($s['title']) ?>">Quote</a>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ========== Why choose us ========== -->
<?php if ($feats): ?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('home_why_tag','Why choose us')) ?></span>
    <h2><?= e(content('home_why_title','Six reasons teams stay with us.')) ?></h2>
    <?php $sub = content('home_why_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  </div>
  <div class="grid grid-3">
    <?php foreach ($feats as $f): ?>
      <div class="feat reveal">
        <div class="ic"><?= e($f['icon'] ?: '▸') ?></div>
        <h3><?= e($f['title']) ?></h3>
        <p><?= e($f['description'] ?? '') ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ========== Projects ========== -->
<?php if ($projects): ?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('home_projects_tag','Selected work')) ?></span>
    <h2><?= e(content('home_projects_title','Recent projects.')) ?></h2>
    <?php $sub = content('home_projects_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  </div>
  <div class="proj-grid">
    <?php foreach ($projects as $p): ?>
      <a class="proj reveal" href="<?= BASE_URL ?>/project.php?slug=<?= e($p['slug']) ?>">
        <div class="cover <?= empty($p['cover_image']) ? 'empty' : '' ?>">
          <?php if (!empty($p['cover_image'])): ?>
            <img src="<?= e(upload_url($p['cover_image'], 'projects')) ?>" alt="">
          <?php endif; ?>
          <span class="arrow">→</span>
        </div>
        <div class="body">
          <div class="meta"><?= e($p['category'] ?: 'Project') ?> · <?= e($p['client'] ?: '—') ?></div>
          <h3><?= e($p['title']) ?></h3>
          <p><?= e(mb_strimwidth($p['short_desc'] ?? '', 0, 100, '…')) ?></p>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:32px">
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/portfolio.php"><?= e(content('home_projects_cta','View all projects →')) ?></a>
  </div>
</section>
<?php endif; ?>

<!-- ========== Testimonials ========== -->
<?php if ($testis): ?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('home_testi_tag','Client voices')) ?></span>
    <h2><?= e(content('home_testi_title','What people say.')) ?></h2>
    <?php $sub = content('home_testi_sub'); if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  </div>
  <div class="testi-slider reveal" style="max-width:760px;margin:0 auto">
    <div class="testi-track">
      <?php foreach ($testis as $t): ?>
        <div class="testi-card">
          <div class="testi-inner">
            <div class="stars"><?= str_repeat('★', max(1, (int)$t['rating'])) ?><?= str_repeat('☆', 5 - max(1, (int)$t['rating'])) ?></div>
            <p class="quote">"<?= e($t['quote']) ?>"</p>
            <div class="who"><b><?= e($t['name']) ?></b> · <?= e($t['designation'] ?? '') ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="dots"></div>
  </div>
</section>
<?php endif; ?>

<!-- ========== FAQ ========== -->
<?php if ($faqs): ?>
<section class="section container">
  <div class="sec-head reveal">
    <span class="kicker"><?= e(content('home_faq_tag','FAQ')) ?></span>
    <h2><?= e(content('home_faq_title','Frequently asked.')) ?></h2>
  </div>
  <div class="acc-group reveal" style="max-width:780px;margin:0 auto">
    <?php foreach ($faqs as $i => $f): ?>
      <details class="acc"<?= $i === 0 ? ' open' : '' ?>>
        <summary><?= e($f['question']) ?></summary>
        <div class="body"><?= nl2br(e($f['answer'])) ?></div>
      </details>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:24px">
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/faq.php"><?= e(content('home_faq_cta','All questions →')) ?></a>
  </div>
</section>
<?php endif; ?>

<!-- ========== CTA card ========== -->
<section class="section container">
  <div class="reveal cta-card">
    <h2><?= e(content('home_cta_title','Ready to build something good?')) ?></h2>
    <p class="muted"><?= e(content('home_cta_sub','Sign up, get a referral code, and start earning points the moment someone you invite registers.')) ?></p>
    <?php if ($signupBonus > 0 && !current_user()): ?>
      <p style="color:var(--accent);font-family:var(--mono);font-size:.9rem;margin-top:6px">🎁 Get <?= $signupBonus ?> welcome points on signup</p>
    <?php endif; ?>
    <div class="flex gap" style="justify-content:center;flex-wrap:wrap;margin-top:18px">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php"><?= e(content('home_cta_primary','Create your account')) ?></a>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/contact.php"><?= e(content('home_cta_secondary','Or just say hi →')) ?></a>
    </div>
  </div>
</section>

<div id="lightbox" class="lightbox"><img alt=""></div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * includes/functions.php
 * Shared helpers: session, CSRF, auth guards, escaping, settings,
 * referral / wallet logic, notifications.
 */

declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

/* ---------------- Session ---------------- */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (empty($_SESSION['__init'])) {
        session_regenerate_id(true);
        $_SESSION['__init'] = true;
    }
}
start_secure_session();

/* ---------------- Escaping ---------------- */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/* ---------------- CSRF ---------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_verify(): bool
{
    $t = $_POST['csrf'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $t);
}
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(419);
        die('Invalid or expired security token. Go back and try again.');
    }
}

/* ---------------- Flash messages ---------------- */
function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['m' => $msg, 't' => $type];
}
function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- Settings ---------------- */
function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT skey,svalue FROM settings') as $r) {
            $cache[$r['skey']] = $r['svalue'];
        }
    }
    return $cache[$key] ?? $default;
}

/* ---------------- Auth guards ---------------- */
function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM users WHERE id=?');
    $st->execute([$_SESSION['uid']]);
    return $st->fetch() ?: null;
}
function require_user(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    if ($u['status'] === 'suspended') {
        session_destroy();
        die('Your account has been suspended. Contact support.');
    }
    return $u;
}
function current_admin(): ?array
{
    if (empty($_SESSION['aid'])) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM admins WHERE id=?');
    $st->execute([$_SESSION['aid']]);
    return $st->fetch() ?: null;
}
function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    return $a;
}

/* ---------------- Misc helpers ---------------- */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}
function gen_referral_code(): string
{
    do {
        $code = 'SOFT' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 4));
        $st = db()->prepare('SELECT 1 FROM users WHERE referral_code=?');
        $st->execute([$code]);
    } while ($st->fetch());
    return $code;
}
function gen_order_no(): string
{
    return 'ORD' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}
function money($n): string
{
    return number_format((float) $n, 2);
}
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------------- Notifications ---------------- */
function notify(int $userId, string $msg): void
{
    $st = db()->prepare('INSERT INTO notifications (user_id,message) VALUES (?,?)');
    $st->execute([$userId, $msg]);
}

/* ---------------- Wallet ---------------- */
function wallet_tx(int $userId, string $type, float $amount, string $reason): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT wallet_balance FROM users WHERE id=? FOR UPDATE');
        $st->execute([$userId]);
        $bal = (float) $st->fetchColumn();
        $bal = $type === 'credit' ? $bal + $amount : $bal - $amount;
        if ($bal < 0) {
            throw new RuntimeException('Insufficient wallet balance.');
        }
        $pdo->prepare('UPDATE users SET wallet_balance=? WHERE id=?')
            ->execute([$bal, $userId]);
        $pdo->prepare(
            'INSERT INTO wallet_transactions
             (user_id,type,amount,balance_after,reason) VALUES (?,?,?,?,?)'
        )->execute([$userId, $type, $amount, $bal, $reason]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Convert points -> BDT using configurable rate.
 * 100 points = BDT 20  (defaults)
 */
function points_to_bdt(int $points): float
{
    $units = (int) setting('points_value_units', 100);
    $bdt   = (float) setting('points_value_bdt', 20);
    if ($units <= 0) {
        return 0.0;
    }
    return round(($points / $units) * $bdt, 2);
}

/**
 * Award a referral when a new user signs up with a referrer.
 * Includes simple fraud checks (same IP / already referred).
 */
function award_referral(int $referrerId, int $newUserId, string $signupIp): void
{
    $pdo = db();

    // Already recorded for this referred user?
    $st = $pdo->prepare('SELECT 1 FROM referrals WHERE referred_id=?');
    $st->execute([$newUserId]);
    if ($st->fetch()) {
        return;
    }

    // Fraud: same signup IP as referrer is suspicious -> keep pending.
    $st = $pdo->prepare('SELECT signup_ip FROM users WHERE id=?');
    $st->execute([$referrerId]);
    $refIp = (string) $st->fetchColumn();

    $autoApprove = (int) setting('referral_auto_approve', 1) === 1;
    $sameIp      = $refIp !== '' && $refIp === $signupIp;
    $points      = (int) setting('points_per_referral', 10);
    $status      = ($autoApprove && !$sameIp) ? 'approved' : 'pending';

    $pdo->prepare(
        'INSERT INTO referrals (referrer_id,referred_id,points_award,status)
         VALUES (?,?,?,?)'
    )->execute([$referrerId, $newUserId, $points, $status]);

    if ($status === 'approved') {
        $pdo->prepare('UPDATE users SET points = points + ? WHERE id=?')
            ->execute([$points, $referrerId]);
        notify($referrerId, "You earned $points points from a referral!");
    }
}

/* ============================================================
 *  V2: Dynamic theme, SEO, navigation helpers
 * ============================================================ */

/**
 * All settings as a flat associative array (cached per request).
 */
function all_settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        foreach (db()->query('SELECT skey, svalue FROM settings')->fetchAll() as $r) {
            $cache[$r['skey']] = $r['svalue'];
        }
    } catch (Throwable $ex) {
        $cache = [];
    }
    return $cache;
}

/**
 * Active theme tokens used to render dynamic CSS variables.
 */
function theme_tokens(): array
{
    $s = all_settings();
    return [
        'primary'   => $s['theme_primary']   ?? '#c6f24e',
        'secondary' => $s['theme_secondary'] ?? '#7ad4ff',
        'accent'    => $s['theme_accent']    ?? '#ff7a59',
        'bg'        => $s['theme_bg']        ?? '#0b0e0d',
        'panel'     => $s['theme_panel']     ?? '#13181a',
        'ink'       => $s['theme_ink']       ?? '#e9efe5',
        // v4 extended color tokens
        'heading'   => $s['theme_heading_color'] ?? ($s['theme_ink'] ?? '#e9efe5'),
        'body'      => $s['theme_body_color']    ?? ($s['theme_ink'] ?? '#e9efe5'),
        'muted'     => $s['theme_muted_color']   ?? '#7a8480',
        'link'      => $s['theme_link_color']    ?? ($s['theme_primary'] ?? '#c6f24e'),
        // fonts
        'h_font'    => $s['theme_font_heading'] ?? 'Outfit',
        'b_font'    => $s['theme_font_body']    ?? 'Inter',
        'm_font'    => $s['theme_font_mono']    ?? 'JetBrains Mono',
    ];
}

/**
 * Google Fonts URL built from the three configured font families.
 */
function theme_font_url(): string
{
    $t = theme_tokens();
    $fams = array_unique(array_filter([$t['h_font'], $t['b_font'], $t['m_font']]));
    $parts = [];
    foreach ($fams as $f) {
        $parts[] = 'family=' . str_replace(' ', '+', $f) . ':wght@400;500;600;700';
    }
    return 'https://fonts.googleapis.com/css2?' . implode('&', $parts) . '&display=swap';
}

/**
 * Inline <style> with dynamic CSS variables — placed AFTER style.css
 * so it overrides defaults.
 */
function theme_inline_css(): string
{
    $t = theme_tokens();
    $h = fn($v) => htmlspecialchars($v, ENT_QUOTES);
    return ":root{"
        . "--accent:" . $h($t['primary'])   . ";"
        . "--accent-2:" . $h($t['secondary']) . ";"
        . "--accent-3:" . $h($t['accent'])  . ";"
        . "--bg:"     . $h($t['bg'])     . ";"
        . "--panel:"  . $h($t['panel'])  . ";"
        . "--ink:"    . $h($t['ink'])    . ";"
        . "--ink-heading:" . $h($t['heading']) . ";"
        . "--ink-body:"    . $h($t['body'])    . ";"
        . "--ink-dim:"     . $h($t['muted'])   . ";"
        . "--link:"        . $h($t['link'])    . ";"
        . "--font-head:'" . $h($t['h_font']) . "',system-ui,sans-serif;"
        . "--font-body:'" . $h($t['b_font']) . "',system-ui,sans-serif;"
        . "--mono:'"      . $h($t['m_font']) . "','Courier New',monospace;"
        . "}";
}

/**
 * Page-level SEO (used by header.php).
 */
function seo_for(string $pageKey): array
{
    $s = all_settings();
    $defaults = [
        'title'    => $s['seo_default_title']       ?? ($s['site_name'] ?? 'SoftBiz'),
        'desc'     => $s['seo_default_description'] ?? '',
        'keywords' => $s['seo_default_keywords']    ?? '',
        'og_image' => $s['seo_default_og_image']    ?? '',
    ];
    try {
        $st = db()->prepare('SELECT * FROM seo_pages WHERE page_key=?');
        $st->execute([$pageKey]);
        $row = $st->fetch();
    } catch (Throwable $ex) {
        $row = false;
    }
    if (!$row) {
        return $defaults;
    }
    return [
        'title'    => $row['meta_title']    ?: $defaults['title'],
        'desc'     => $row['meta_desc']     ?: $defaults['desc'],
        'keywords' => $row['meta_keywords'] ?: $defaults['keywords'],
        'og_image' => $row['og_image']      ?: $defaults['og_image'],
    ];
}

/**
 * Fetch active menu items for header or footer.
 * Falls back to a built-in default set if the table is missing/empty
 * so the site is still navigable before v2 migration runs.
 */
function menu_items(string $location): array
{
    try {
        $st = db()->prepare(
            "SELECT * FROM menu_items
              WHERE location=? AND status='active'
              ORDER BY sort_order, id"
        );
        $st->execute([$location]);
        $rows = $st->fetchAll();
        if ($rows) {
            return $rows;
        }
    } catch (Throwable $ex) {
        // Table missing — fall through to defaults
    }
    /* Default menu so the nav still renders before migration */
    $defaults = [
        'header' => [
            ['label' => 'Home',      'url' => '/index.php'],
            ['label' => 'About',     'url' => '/about.php'],
            ['label' => 'Services',  'url' => '/services.php'],
            ['label' => 'Portfolio', 'url' => '/portfolio.php'],
            ['label' => 'Pricing',   'url' => '/pricing.php'],
            ['label' => 'Blog',      'url' => '/blog.php'],
            ['label' => 'FAQ',       'url' => '/faq.php'],
            ['label' => 'Contact',   'url' => '/contact.php'],
        ],
        'footer' => [
            ['label' => 'About Us',  'url' => '/about.php'],
            ['label' => 'Services',  'url' => '/services.php'],
            ['label' => 'Portfolio', 'url' => '/portfolio.php'],
            ['label' => 'Blog',      'url' => '/blog.php'],
            ['label' => 'Privacy',   'url' => '/privacy.php'],
            ['label' => 'Terms',     'url' => '/terms.php'],
            ['label' => 'FAQ',       'url' => '/faq.php'],
            ['label' => 'Contact',   'url' => '/contact.php'],
        ],
    ];
    return $defaults[$location] ?? [];
}

/**
 * URL of an uploaded media file (or empty if filename empty).
 * $folder: media | services | blogs | projects | hero
 */
function upload_url(string $filename, string $folder = 'media'): string
{
    if ($filename === '') {
        return '';
    }
    return BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($filename);
}

/**
 * Defensive query helper — returns rows or [] on any DB exception.
 * Use for non-critical dynamic content so a missing table/column
 * doesn't 500 the page.
 */
function safe_query(string $sql, array $params = []): array
{
    try {
        if ($params) {
            $st = db()->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        }
        return db()->query($sql)->fetchAll();
    } catch (Throwable $ex) {
        error_log('safe_query failed: ' . $ex->getMessage());
        return [];
    }
}

/**
 * Defensive scalar — returns first column of first row, or fallback.
 */
function safe_scalar(string $sql, array $params = [], $fallback = 0)
{
    try {
        if ($params) {
            $st = db()->prepare($sql);
            $st->execute($params);
            $v = $st->fetchColumn();
        } else {
            $v = db()->query($sql)->fetchColumn();
        }
        return $v === false ? $fallback : $v;
    } catch (Throwable $ex) {
        error_log('safe_scalar failed: ' . $ex->getMessage());
        return $fallback;
    }
}

/**
 * Award the configured signup bonus to a newly registered user.
 * Returns the number of points awarded (0 if disabled/missing).
 */
function award_signup_bonus(int $userId): int
{
    $bonus = (int) (all_settings()['signup_bonus_points'] ?? 0);
    if ($bonus <= 0) {
        return 0;
    }
    try {
        db()->prepare('UPDATE users SET points = points + ? WHERE id = ?')
            ->execute([$bonus, $userId]);
        notify($userId, "Welcome bonus: $bonus points have been credited to your account.");
    } catch (Throwable $ex) {
        return 0;
    }
    return $bonus;
}

/**
 * Fetch a WYSIWYG page by slug.  Returns null when missing.
 */
function get_page(string $slug): ?array
{
    try {
        $st = db()->prepare("SELECT * FROM pages WHERE slug=? AND status='active' LIMIT 1");
        $st->execute([$slug]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $ex) {
        return null;
    }
}

/**
 * Render rich-text page body with a small allowlist of safe HTML.
 * Used by the public site to render WYSIWYG content from the admin.
 */
function safe_html(string $html): string
{
    // Allow a sensible subset.  strip_tags handles most attacks; strip
    // attributes from the surviving tags to prevent on*="" handlers.
    $allowed = '<p><br><strong><b><em><i><u><a><ul><ol><li><h2><h3><h4><blockquote><code><pre><hr><img>';
    $html = strip_tags($html, $allowed);
    // Remove any javascript: URIs and event handler attributes
    $html = preg_replace('#\son\w+\s*=\s*"[^"]*"#i', '', $html);
    $html = preg_replace("#\son\w+\s*=\s*'[^']*'#i", '', $html);
    $html = preg_replace('#javascript\s*:#i', '', $html);
    return $html;
}

/* ============================================================
 *  V4: editable copy, extended theme tokens
 * ============================================================ */

/**
 * All site_content rows as a cached associative array.
 */
function all_content(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        foreach (db()->query('SELECT ckey, cvalue FROM site_content')->fetchAll() as $r) {
            $cache[$r['ckey']] = $r['cvalue'];
        }
    } catch (Throwable $ex) {
        $cache = [];
    }
    return $cache;
}

/**
 * Fetch a single editable copy string with a fallback default.
 * Use everywhere a page renders headings/sub-headings/CTAs.
 */
function content(string $key, string $default = ''): string
{
    $all = all_content();
    return $all[$key] ?? $default;
}

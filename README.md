# SoftBiz — Software Business Platform (Core PHP)

A complete software-business website with a referral system, points→wallet
economy, service ordering, payments, withdrawals, and a full admin panel.
Built in **Core PHP (PDO) + MySQL + Bootstrap 5**, no framework.

---

## 1. Requirements

- PHP 8.0+ (tested on 8.3) with `pdo_mysql` extension
- MySQL 5.7+ / MariaDB 10.3+
- Apache or Nginx (or PHP's built-in server for local testing)

## 2. Installation

### Option A — Fresh install (wipes existing data)

Use this if you're installing for the first time, or want to start over.
Drops all existing tables and rebuilds the entire 20-table schema with
demo content.

**phpMyAdmin:** click *Import* → choose `database/install.sql` → click *Go*.

**Command line:**

```bash
mysql -u root -p < database/install.sql
```

The script starts with `CREATE DATABASE IF NOT EXISTS softbiz`, so you do
not need to create the database manually first.

### Option B — Safe install / upgrade (preserves any existing data)

Use this if you already have a working database with real data, or simply
prefer a non-destructive import. Creates any missing tables (all 21 of
them — 12 v1 core + 8 v2 dynamic + 1 v3 pages), seeds defaults into empty
tables only, and never touches any rows that already exist.

```bash
mysql -u root -p softbiz < database/upgrade_v2.sql
```

This file is fully idempotent — safe to re-run any number of times. It
works on an empty database, a partial install, a full v1 install, or an
already-upgraded v2/v3 install.

> If you're upgrading from a v2 install that's already been imported,
> you only need `upgrade_v3.sql` (it just adds the `pages` table and the
> `signup_bonus_points` setting and flips the default fonts to Outfit
> + Inter). Running `upgrade_v2.sql` again is harmless either way.

### Default login

| Role  | Email                  | Password   |
|-------|------------------------|------------|
| Admin | admin@softbiz.test     | Admin@123  |
| User  | user@softbiz.test      | User@123   |
| User  | ayesha@softbiz.test    | User@123   |

### b. Configure the database connection

Edit `config/config.php` and set your DB credentials:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'softbiz';
const DB_USER = 'root';
const DB_PASS = '';        // your MySQL password
```

`BASE_URL` is auto-detected; override it in `config/config.php` only if
the app lives in a non-standard sub-path.

### c. Point the web server at the project root

**Apache (vhost docroot)** → set `DocumentRoot` to the `swbiz/` folder.

**Local quick test** (no Apache needed):

```bash
cd swbiz
php -S localhost:8000
```

Then open <http://localhost:8000/>.

### d. Writable uploads

Ensure these stay writable by the web server:

```
uploads/services/
uploads/blogs/
```

## 3. Demo Credentials

| Role  | URL                  | Email                | Password   |
|-------|----------------------|----------------------|------------|
| Admin | `/admin/login.php`   | admin@softbiz.test   | Admin@123  |
| User  | `/login.php`         | user@softbiz.test    | User@123   |
| User  | `/login.php`         | ayesha@softbiz.test  | User@123   |

The demo user starts with **150 points** and **৳300** wallet balance so you
can immediately test discounts and withdrawals.

## 4. Key Flows to Try

1. **Referral** — register a new account using referral code `SOFTAB12`.
   With auto-approve on (default) the referrer is credited 10 points.
2. **Points → Wallet** — User dashboard → Wallet → convert points in blocks
   (100 pts = ৳20 by default; configurable in admin Settings).
3. **Order with discount** — User → Services → Checkout. Points discount and
   wallet balance are applied; if the order is fully covered it is marked
   paid, otherwise it routes to the payment page.
4. **Payment** — gateways are **simulated** with explicit success/fail
   buttons. Real-integration hook points are documented in
   `user/payment.php` (SSLCommerz / bKash / Nagad / Rocket / Stripe / PayPal).
5. **Withdraw** — User requests a withdrawal; funds are *held* immediately.
   Admin → Withdrawals → approve (pays out) or reject (auto-returns funds).
6. **Admin** — manage users, referrals, wallet ledger, services + categories
   (with image upload), orders (status / verify payment / refund), payments,
   withdrawals, blog CMS, and system settings.

## 5. Configurable Settings (Admin → Settings)

`points_per_referral`, `points_value_units`, `points_value_bdt`,
`min_withdraw`, `referral_auto_approve`, `site_name`, `currency`,
`contact_email`, `contact_phone`.

## 6. Security Notes

- All DB access via **PDO prepared statements** (no emulated prepares).
- Passwords hashed with **bcrypt** (`password_hash`/`password_verify`).
- **CSRF tokens** on every state-changing form.
- Output escaped via `e()` (XSS protection).
- **Login attempt limiter**: 5 failures → 15-minute lockout (user & admin).
- Hardened session cookies; separate user/admin auth.
- Wallet changes always go through a transactional ledger (`wallet_tx`)
  with `SELECT ... FOR UPDATE`, so balances never desync from the
  `wallet_transactions` history.

## 7. Payment Gateways

Gateways are **simulated** by design so the project runs with zero external
accounts. To go live, replace the simulated block in `user/payment.php` with
the real SDK/redirect calls — each provider's integration point is marked
with a `// REAL INTEGRATION:` comment describing exactly what to add.

## 8. Dynamic Content & Theme (v2)

Everything visible on the public site is editable from the admin panel —
no template surgery required.

### Admin → Site Content
- **Hero Slider** (`/admin/hero.php`) — title, subtitle, CTA, image, sort/status
- **Why Choose Us** (`/admin/features.php`) — icon, title, description blocks
- **Testimonials** (`/admin/testimonials.php`) — name, role, quote, rating, avatar
- **FAQs** (`/admin/faqs.php`) — Q&A with sort order; accordion auto-renders
- **Projects** (`/admin/projects.php`) — full CRUD with cover image + multi-image
  gallery, slug auto-generated, "featured" toggle, slug-based detail page
  at `/project.php?slug=…`
- **Media Library** (`/admin/media.php`) — drag-and-drop multi-upload, copy-URL,
  alt-text editor, lightbox preview

### Admin → Configuration
- **Header/Footer** (`/admin/menus.php`) — logo (text or image), menu items
  for both locations, social links, footer about/copyright
- **SEO Manager** (`/admin/seo.php`) — site-wide defaults + per-page overrides
  for title, meta description, keywords and OG/social share image. Eight
  page keys are wired up: home/about/services/portfolio/pricing/blog/faq/contact
- **Theme & Fonts** (`/admin/theme.php`) — six color tokens
  (primary/secondary/accent/bg/panel/ink) with native color pickers, two font
  families (heading & body) from a curated Google Fonts list, plus a live
  preview that updates instantly before saving. Once saved, the theme applies
  to every public page _and_ the admin panel itself.

### How the dynamism works
- `includes/header.php` calls `seo_for($pageKey)` and emits the right meta
  tags, OG tags, and Google Fonts URL based on settings.
- `includes/footer.php` loops `menu_items('footer')` and `social_*` settings.
- A small inline `<style>` block emits `:root { --accent: …; --font-head: …; }`
  so the rest of `assets/css/style.css` automatically picks up the new theme.
- The public site adds `assets/js/interactive.js` — hero slider, testimonial
  slider, IntersectionObserver scroll-reveal, FAQ accordion (native `<details>`
  with exclusive-open), animated counters, and an ESC-dismissible lightbox.

## 9. v3 — Members-only pricing, Pages & Signup bonus

### Login-gated pricing
Public pages (home, services list, single service, pricing) now show
**🔒 Login to see price** with Login and Get Quote buttons. Once a user
logs in, prices appear normally and the dashboard surfaces them
everywhere. This nudges browsers into signing up and protects pricing
from competitors.

### Signup bonus
Every new account gets a configurable points bonus on registration.
The amount lives in `settings.signup_bonus_points` (default 50; set to
0 to disable). The register page shows the bonus banner; the welcome
notification mentions the credit; the admin sees recipients in **Users
→ 🎁** column. Adjust the amount from **Admin → Settings**.

### Page Settings (WYSIWYG)
The new **Admin → Site Content → Pages (WYSIWYG)** module lets admins
edit any static page — about, contact, terms, privacy, or anything new
— with a rich-text editor (TinyMCE, dark theme, no API key needed).
Each page has: title, subtitle, cover image, body HTML, status.
Public renderer at `/page.php?slug=…`. The four built-in pages
(`about.php`, `contact.php`, `privacy.php`, `terms.php`) pull their
content from this table automatically.

### Default fonts: Outfit + Inter
Heading font is now **Outfit**, body font **Inter** — a cleaner, more
modern pairing. Admins can switch to any other Google Font from
**Admin → Theme & Fonts** with a live preview.

## 10. v4 — Editable site copy, pending payments, full theme control

### Site Content editor
A new **Admin → Site Content → Section Copy** module lets you edit every
visible heading, sub-heading, kicker tag, and CTA on the public site
without touching code. All site-wide copy lives in a dedicated
`site_content` table keyed by section (home_services, pricing_page,
counter_users, ...). The form is grouped by section with a sticky
quick-jump nav at the top.

### Pending payments
Orders awaiting payment now carry `payment_status='pending'` (the enum
was extended from {unpaid, paid, failed, refunded} to include `pending`
as the new default). The dashboard surfaces pending counts, the orders
table shows a yellow "Pay now" button, and the admin dashboard
highlights how many orders are awaiting payment. Old "unpaid" rows
without a successful payment record are migrated to "pending" by the
upgrade script.

### Full theme control
The Theme Manager now exposes 10 color tokens (primary, secondary,
accent, bg, panel, ink, **heading-color**, **body-color**,
**muted-color**, **link-color**) and 3 fonts (heading, body, monospace).
Live preview reflects every token. The CSS variables `--ink-heading`,
`--ink-body`, `--ink-dim`, `--link`, `--mono` are emitted globally and
consumed by every page, every section.

### More interactive design
The public site got a layer of micro-interactions: shimmer animation on
the final CTA card, animated underline on section headings as they
scroll into view, ghost-button hover gradient, card hover lift with
accent-tinted shadow, project-card inset border on hover, feature-icon
rotation, hover-translate on tags, nav-link underline animation. The
admin dashboard mirrors the user dashboard: greeting card, four-tile
overview, top-referrers panel, click-through quick actions.

## 11. v5 — Neon-Purple Premium Theme

The defaults have shifted from the original dark-engineering green to a
**futuristic neon-purple aesthetic**. Backgrounds are deep navy/black
(`#070014` / `#0b001f`), brand colors are pink → purple → violet
gradients (`#ff4fd8 → #a855f7 → #8b5cf6`), and text is white headings
on `#b7b3c9` body. Borders use `rgba(255,255,255,0.08)` for the glass /
luxe feel.

### What that looks like in practice
- Buttons are pill-shaped with the brand gradient and pink glow on hover
- Section headings render as gradient text with an animated neon underline
- Cards have soft glass backgrounds with a gradient mask that fades in on hover
- Stats and counters display as gradient-text numbers
- The hero slider sits on radial pink/violet glow layers
- Quote blocks open with an oversized gradient `❝`
- Side-nav active state shows a vertical gradient bar with pink glow
- The final CTA card has a shimmering linear sweep animation
- Social icons fill with the brand gradient and lift on hover

### Customising further
All ten color tokens and three font families remain editable from
**Admin → Configuration → Theme & Fonts**, with the live preview now
showing every neon element exactly as it will appear on the public site.
Existing installs that already customised their palette will keep those
custom values — `upgrade_v5.sql` only touches settings that still match
the very first dark-engineering defaults.

## 12. Project Structure

```
swbiz/
├── admin/         Admin panel (auth + 19 management modules)
├── user/          User dashboard (orders, wallet, referrals, withdraw…)
├── assets/        css / js / img (+ interactive.js for v2 motion)
├── config/        config.php (DB + PDO singleton)
├── includes/      functions.php, header/footer partials
├── uploads/       services/ blogs/ projects/ hero/ testimonials/ media/
├── database/      install.sql (fresh), upgrade_v2.sql (one-shot to current), upgrade_v3.sql, upgrade_v4.sql, upgrade_v5.sql (neon theme), schema.sql (v1 only)
└── *.php          public site (home, services, blog, project, etc.)
```

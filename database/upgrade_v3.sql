-- ============================================================
--  SoftBiz — V3 Migration (signup bonus + WYSIWYG pages)
--  Safe to re-run.  Adds:
--    - settings: signup_bonus_points (default 50)
--    - settings: theme_font_heading/body → 'Outfit'/'Inter'
--    - new table: pages (WYSIWYG-editable static pages)
--    - 4 seeded pages: about, contact, privacy, terms
--
--  HOW TO IMPORT:
--    mysql -u root -p softbiz < database/upgrade_v3.sql
--  Or in phpMyAdmin: Import this file into the `softbiz` database.
-- ============================================================
USE softbiz;

-- ------------------------------------------------------------
--  1.  Signup bonus setting (default 50 points)
-- ------------------------------------------------------------
INSERT IGNORE INTO settings (skey, svalue) VALUES
  ('signup_bonus_points', '50');

-- ------------------------------------------------------------
--  2.  Default fonts → Outfit + Inter
--  Use UPDATE so existing installs flip to the new defaults;
--  admins can still override from Theme Manager later.
-- ------------------------------------------------------------
UPDATE settings SET svalue = 'Outfit' WHERE skey = 'theme_font_heading' AND svalue IN ('Space Grotesk','Inter');
UPDATE settings SET svalue = 'Inter'  WHERE skey = 'theme_font_body'    AND svalue = 'Space Grotesk';
INSERT IGNORE INTO settings (skey, svalue) VALUES
  ('theme_font_heading', 'Outfit'),
  ('theme_font_body',    'Inter');

-- ------------------------------------------------------------
--  3.  Pages table — WYSIWYG static content
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug         VARCHAR(80) NOT NULL UNIQUE,    -- 'about', 'contact', 'privacy', 'terms', ...
  title        VARCHAR(200) NOT NULL,
  subtitle     VARCHAR(300) DEFAULT NULL,
  body_html    MEDIUMTEXT,
  cover_image  VARCHAR(255) DEFAULT NULL,
  status       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed 4 standard pages (only if missing)
INSERT INTO pages (slug, title, subtitle, body_html, status)
SELECT 'about', 'About SoftBiz',
  'Engineering not templates — and rewards on every order.',
  '<p>SoftBiz builds modern software for ambitious teams. We work on websites, mobile apps, design systems, and growth campaigns. Every project is hand-crafted by senior engineers — no templates, no shortcuts.</p>
<p>What makes us different is the <strong>reward economy</strong> built into every order. Refer a friend and you earn points automatically. Convert those points to wallet credit you can spend on any service, or withdraw via bKash, Nagad or bank transfer.</p>
<h3>Our values</h3>
<ul>
  <li><strong>Ship fast.</strong> Weekly demos, no ceremony, results you can see.</li>
  <li><strong>Be transparent.</strong> Fixed quotes, live progress, no surprise invoices.</li>
  <li><strong>Stay on.</strong> Free 30-day post-launch support on every project.</li>
</ul>
<p>If you''re building something that matters, we''d love to hear about it.</p>',
  'active'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug='about');

INSERT INTO pages (slug, title, subtitle, body_html, status)
SELECT 'contact', 'Get in touch',
  'Tell us about your project — we usually reply within a business day.',
  '<p>The fastest way to reach us is the form below, but you can also drop us a line directly:</p>
<ul>
  <li><strong>Email:</strong> support@softbiz.test</li>
  <li><strong>Phone:</strong> +880 1700-000000</li>
  <li><strong>Hours:</strong> Sun–Thu, 10am–6pm BDT</li>
</ul>
<p>For technical support on existing orders, please log in and use the dashboard. For sales, partnerships, or press, this form is the right place.</p>',
  'active'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug='contact');

INSERT INTO pages (slug, title, subtitle, body_html, status)
SELECT 'privacy', 'Privacy Policy',
  'How we collect, use, and protect your information.',
  '<h3>1. Information we collect</h3>
<p>When you register on SoftBiz we collect your name, email, phone (optional), and a hashed password. We also log the IP address used at signup to detect fraudulent referral chains.</p>
<h3>2. How we use it</h3>
<p>Your information is used to deliver the services you order, process payments and refunds, send order updates, and award referral points. We never sell or rent your data to third parties.</p>
<h3>3. Cookies</h3>
<p>We use a single session cookie to keep you logged in. We do not use third-party tracking or advertising cookies.</p>
<h3>4. Your rights</h3>
<p>You can request a copy of your data, or have your account deleted, at any time by contacting support@softbiz.test. We will respond within 7 business days.</p>',
  'active'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug='privacy');

INSERT INTO pages (slug, title, subtitle, body_html, status)
SELECT 'terms', 'Terms of Service',
  'The rules of the road for using SoftBiz.',
  '<h3>1. Acceptance of terms</h3>
<p>By using SoftBiz, you agree to these terms. If you do not agree, please do not register or place an order.</p>
<h3>2. Account responsibility</h3>
<p>You are responsible for the security of your account credentials. Notify us immediately if you suspect unauthorized access.</p>
<h3>3. Payments and refunds</h3>
<p>All prices are in Bangladeshi Taka unless stated otherwise. Pending orders can be cancelled with a full refund. Refunds on processed orders are issued at the admin''s discretion within 3 business days.</p>
<h3>4. Referrals and points</h3>
<p>Referral points are awarded only for genuine, unique signups. Fraudulent referrals (duplicate accounts, bots, IP-stuffing) will be voided and the offending accounts may be suspended.</p>
<h3>5. Changes to these terms</h3>
<p>We may update these terms from time to time. Significant changes will be announced via email or on this page.</p>',
  'active'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug='terms');

-- ============================================================
--  Done.  Login: admin@softbiz.test / Admin@123
-- ============================================================

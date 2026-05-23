-- ============================================================
--  SoftBiz v2 — COMPLETE Database (fresh install)
--  This single file creates the entire database from scratch:
--   - 12 core tables (users, services, orders, etc.)
--   - 8 v2 dynamic-content tables (hero_slides, projects, etc.)
--   - All settings (incl. theme + SEO + branding keys)
--   - Demo data so the site is fully populated on first run
--
--  HOW TO IMPORT (phpMyAdmin):
--    1. Create database `softbiz` (or use existing — script does too)
--    2. Open the DB, click "Import", pick this file, click "Go"
--
--  HOW TO IMPORT (CLI):
--    mysql -u root -p < database/install.sql
--
--  WARNING: This file DROPS all existing tables. If you already
--  have production data, use database/upgrade_v2.sql instead.
-- ============================================================

CREATE DATABASE IF NOT EXISTS softbiz
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE softbiz;

SET FOREIGN_KEY_CHECKS = 0;

-- v2 tables (drop first because they may reference v1)
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS seo_pages;
DROP TABLE IF EXISTS pages;
DROP TABLE IF EXISTS site_content;
DROP TABLE IF EXISTS media;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS faqs;
DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS features;
DROP TABLE IF EXISTS hero_slides;

-- v1 tables
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS withdrawals;
DROP TABLE IF EXISTS wallet_transactions;
DROP TABLE IF EXISTS referrals;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS blogs;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  V1 CORE TABLES
-- ============================================================

CREATE TABLE users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(120) NOT NULL,
  email           VARCHAR(160) NOT NULL UNIQUE,
  phone           VARCHAR(30)  DEFAULT NULL,
  password        VARCHAR(255) NOT NULL,
  referral_code   VARCHAR(20)  NOT NULL UNIQUE,
  referred_by     INT UNSIGNED DEFAULT NULL,
  points          INT          NOT NULL DEFAULT 0,
  wallet_balance  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  signup_ip       VARCHAR(45)  DEFAULT NULL,
  status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
  reset_token     VARCHAR(64)  DEFAULT NULL,
  reset_expires   DATETIME     DEFAULT NULL,
  failed_logins   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  lock_until      DATETIME     DEFAULT NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_referrer FOREIGN KEY (referred_by)
      REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(160) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  lock_until    DATETIME DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  slug       VARCHAR(140) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE services (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  INT UNSIGNED DEFAULT NULL,
  title        VARCHAR(160) NOT NULL,
  slug         VARCHAR(180) NOT NULL UNIQUE,
  description  TEXT,
  price        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  image        VARCHAR(255) DEFAULT NULL,
  is_featured  TINYINT(1) NOT NULL DEFAULT 0,
  status       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_services_cat FOREIGN KEY (category_id)
      REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE orders (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no        VARCHAR(30) NOT NULL UNIQUE,
  user_id         INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED DEFAULT NULL,
  service_title   VARCHAR(160) NOT NULL,
  base_price      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  points_used     INT          NOT NULL DEFAULT 0,
  wallet_used     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  final_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  order_status    ENUM('pending','processing','completed','cancelled','refunded')
                    NOT NULL DEFAULT 'pending',
  payment_status  ENUM('pending','unpaid','paid','failed','refunded')
                    NOT NULL DEFAULT 'pending',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_service FOREIGN KEY (service_id)
      REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  gateway     VARCHAR(40) NOT NULL,
  txn_id      VARCHAR(80) DEFAULT NULL,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status      ENUM('initiated','success','failed','refunded')
                NOT NULL DEFAULT 'initiated',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id)
      REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE referrals (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referrer_id   INT UNSIGNED NOT NULL,
  referred_id   INT UNSIGNED NOT NULL,
  points_award  INT NOT NULL DEFAULT 0,
  status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_referred (referred_id),
  CONSTRAINT fk_ref_referrer FOREIGN KEY (referrer_id)
      REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_referred FOREIGN KEY (referred_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wallet_transactions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  type          ENUM('credit','debit') NOT NULL,
  amount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reason        VARCHAR(180) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wtx_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE withdrawals (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  method       VARCHAR(40) NOT NULL,
  account_info VARCHAR(160) NOT NULL,
  status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note   VARCHAR(255) DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wd_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE blogs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  slug        VARCHAR(220) NOT NULL UNIQUE,
  body        MEDIUMTEXT,
  image       VARCHAR(255) DEFAULT NULL,
  status      ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE settings (
  skey   VARCHAR(60) PRIMARY KEY,
  svalue VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  message    VARCHAR(255) NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  V2 DYNAMIC CONTENT TABLES
-- ============================================================

CREATE TABLE hero_slides (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  subtitle    VARCHAR(300) DEFAULT NULL,
  cta_label   VARCHAR(60)  DEFAULT NULL,
  cta_url     VARCHAR(255) DEFAULT NULL,
  image       VARCHAR(255) DEFAULT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE features (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  icon        VARCHAR(10)  DEFAULT NULL,
  title       VARCHAR(160) NOT NULL,
  description VARCHAR(500) DEFAULT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE testimonials (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  designation VARCHAR(160) DEFAULT NULL,
  quote       TEXT NOT NULL,
  rating      TINYINT NOT NULL DEFAULT 5,
  image       VARCHAR(255) DEFAULT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE faqs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question    VARCHAR(255) NOT NULL,
  answer      TEXT NOT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE projects (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200) NOT NULL,
  slug          VARCHAR(220) NOT NULL UNIQUE,
  client        VARCHAR(160) DEFAULT NULL,
  category      VARCHAR(80)  DEFAULT NULL,
  short_desc    VARCHAR(500) DEFAULT NULL,
  description   MEDIUMTEXT,
  cover_image   VARCHAR(255) DEFAULT NULL,
  gallery_json  TEXT DEFAULT NULL,
  tech_stack    VARCHAR(255) DEFAULT NULL,
  project_url   VARCHAR(255) DEFAULT NULL,
  completed_on  DATE DEFAULT NULL,
  is_featured   TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE media (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  filename    VARCHAR(255) NOT NULL,
  alt_text    VARCHAR(255) DEFAULT NULL,
  size_bytes  INT UNSIGNED NOT NULL DEFAULT 0,
  width       INT UNSIGNED DEFAULT NULL,
  height      INT UNSIGNED DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE seo_pages (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page_key      VARCHAR(80) NOT NULL UNIQUE,
  meta_title    VARCHAR(200) DEFAULT NULL,
  meta_desc     VARCHAR(500) DEFAULT NULL,
  meta_keywords VARCHAR(255) DEFAULT NULL,
  og_image      VARCHAR(255) DEFAULT NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location    ENUM('header','footer') NOT NULL,
  label       VARCHAR(80) NOT NULL,
  url         VARCHAR(255) NOT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE pages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug         VARCHAR(80) NOT NULL UNIQUE,
  title        VARCHAR(200) NOT NULL,
  subtitle     VARCHAR(300) DEFAULT NULL,
  body_html    MEDIUMTEXT,
  cover_image  VARCHAR(255) DEFAULT NULL,
  status       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE site_content (
  ckey       VARCHAR(80)  PRIMARY KEY,
  cvalue     TEXT NOT NULL,
  label      VARCHAR(160) DEFAULT NULL,
  section    VARCHAR(60)  DEFAULT NULL,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
--  SEED DATA — V1
-- ============================================================

-- Admin user.  Email: admin@softbiz.test  Password: Admin@123
INSERT INTO admins (name, email, password) VALUES
('Super Admin', 'admin@softbiz.test',
 '$2y$10$6Ayw64MsRocTAhEy4TCtDuuDslm0VVVJU9uek.GEkteUGpZmP0eim');

-- Demo users.  Password for both: User@123
INSERT INTO users (name,email,phone,password,referral_code,points,wallet_balance,signup_ip) VALUES
('Demo User','user@softbiz.test','+8801710000001',
 '$2y$10$nOfXyYZrwMyAuh0.sKlNNu2zPmiecNoVG71v7pipAbLj1wER8DcvK','SOFTAB12',150,300.00,'127.0.0.1'),
('Ayesha Rahman','ayesha@softbiz.test','+8801710000002',
 '$2y$10$nOfXyYZrwMyAuh0.sKlNNu2zPmiecNoVG71v7pipAbLj1wER8DcvK','SOFTCD34',0,0.00,'127.0.0.1');

-- Categories
INSERT INTO categories (name, slug) VALUES
('Web Development',   'web-development'),
('Mobile Apps',       'mobile-apps'),
('UI/UX Design',      'ui-ux-design'),
('Digital Marketing', 'digital-marketing');

-- Services
INSERT INTO services (category_id, title, slug, description, price, discount, is_featured, status) VALUES
(1,'Business Website','business-website','A modern responsive 5-page business website with CMS.',25000,2000,1,'active'),
(1,'E-Commerce Store','ecommerce-store','Full online store with cart, checkout and payment gateway.',60000,5000,1,'active'),
(2,'Android App','android-app','Native Android application with backend API.',90000,0,1,'active'),
(2,'iOS App','ios-app','Native iOS application built with Swift.',95000,0,0,'active'),
(3,'Brand UI Kit','brand-ui-kit','Complete design system and component library.',18000,1500,0,'active'),
(4,'SEO Package','seo-package','3-month on-page and off-page SEO campaign.',15000,0,1,'active');

-- Blog posts
INSERT INTO blogs (title,slug,body,status) VALUES
('Why Every Business Needs a Website in 2026','why-business-website',
 'A strong online presence is no longer optional. In this post we explore how a professional website builds trust, generates leads, and scales your brand.','published'),
('Referral Marketing: Turn Customers into Promoters','referral-marketing',
 'Referral programs are one of the highest-ROI growth channels. Learn how our wallet and points system rewards loyal customers.','published');

-- ============================================================
--  SEED — Settings (v1 core + v2 theme/SEO/branding)
-- ============================================================
INSERT INTO settings (skey, svalue) VALUES
  -- v1 core
  ('site_name',                'SoftBiz'),
  ('points_per_referral',      '10'),
  ('points_value_units',       '100'),
  ('points_value_bdt',         '20'),
  ('min_withdraw',             '500'),
  ('referral_auto_approve',    '1'),
  ('currency',                 'BDT'),
  ('contact_email',            'support@softbiz.test'),
  ('contact_phone',            '+880 1700-000000'),
  ('signup_bonus_points',      '50'),
  -- v2 theme tokens
  ('theme_primary',            '#ff4fd8'),
  ('theme_secondary',          '#8b5cf6'),
  ('theme_accent',             '#a855f7'),
  ('theme_bg',                 '#070014'),
  ('theme_panel',              '#0b001f'),
  ('theme_ink',                '#ffffff'),
  ('theme_font_heading',       'Outfit'),
  ('theme_font_body',          'Inter'),
  ('theme_font_mono',          'JetBrains Mono'),
  ('theme_heading_color',      '#ffffff'),
  ('theme_body_color',         '#b7b3c9'),
  ('theme_muted_color',        '#7a728f'),
  ('theme_link_color',         '#ff4fd8'),
  -- v2 SEO defaults
  ('seo_default_title',        'SoftBiz — Software, Referrals & Rewards'),
  ('seo_default_description',  'Modern software services with built-in referral rewards and wallet payments.'),
  ('seo_default_keywords',     'software, web development, mobile apps, referral, wallet'),
  ('seo_default_og_image',     ''),
  -- v2 branding / footer
  ('logo_text',                'SoftBiz'),
  ('logo_image',               ''),
  ('footer_about',             'We build software people actually want to use — websites, apps, design systems and growth campaigns. Earn rewards every time you refer a friend.'),
  ('footer_copyright',         '© SoftBiz. All rights reserved.'),
  -- v2 social
  ('social_facebook',          'https://facebook.com'),
  ('social_twitter',           'https://twitter.com'),
  ('social_linkedin',          'https://linkedin.com'),
  ('social_instagram',         'https://instagram.com'),
  ('social_youtube',           '');

-- ============================================================
--  SEED — V2 dynamic content
-- ============================================================

INSERT INTO hero_slides (title, subtitle, cta_label, cta_url, sort_order) VALUES
('Software that pays you back',
 'Build with us, refer your friends, and earn wallet rewards on every order.',
 'Browse Services', '/services.php', 1),
('Engineering — not templates',
 'Every project is hand-crafted. Web, mobile, design systems and growth.',
 'See Our Work', '/portfolio.php', 2),
('Wallet-powered checkout',
 'Convert your points to wallet credit and pay for any service instantly.',
 'How It Works', '/about.php', 3);

INSERT INTO features (icon, title, description, sort_order) VALUES
('⚡','Ship Fast',    'Senior engineers, weekly demos, zero ceremony.', 1),
('🛡','Built Secure', 'Hardened defaults: PDO, CSRF, bcrypt — no afterthoughts.', 2),
('💎','Design First', 'Every UI is custom — we do not reskin templates.', 3),
('🪙','You Earn Back','Every order pays referral points & wallet credit.', 4),
('🤝','Transparent',  'Fixed quotes, live progress, no surprise invoices.', 5),
('🚀','We Stay On',   'Free 30-day post-launch support on every project.', 6);

INSERT INTO testimonials (name, designation, quote, rating, sort_order) VALUES
('Rashed Ahmed','CEO, Northwind Bazar',
 'Their team shipped our e-commerce build two weeks early and the referral system has already paid for itself.', 5, 1),
('Nadia Karim','Founder, Linea Studio',
 'Clean code, gorgeous UI, and the wallet feature delighted our customers. Worth every taka.', 5, 2),
('Tanvir Hossain','CTO, Pulse Health',
 'The most communicative agency we have worked with. Daily demos, sensible defaults, no drama.', 5, 3),
('Sumaiya Rahman','Marketing Lead, GreenLeaf',
 'Our SEO project moved us from page 4 to top-3 in two months. They actually understand growth.', 5, 4);

INSERT INTO faqs (question, answer, sort_order) VALUES
('How does the referral system work?',
 'Share your referral code at signup. When someone registers with it, you earn points automatically. Points convert to wallet credit you can use on any order or withdraw via supported methods.', 1),
('How many points = how much money?',
 'By default 100 points = ৳20. The admin can change this conversion in Settings at any time.', 2),
('Which payment methods do you support?',
 'SSLCommerz, bKash, Nagad, Rocket, Stripe and PayPal. You can also pay any amount from your wallet balance.', 3),
('Can I get a refund?',
 'Yes — pending orders can be cancelled with a full points + wallet refund. Refunds on processed orders are issued by admin within 3 business days.', 4),
('Is there a minimum withdrawal amount?',
 'The default minimum is ৳500 but admins can adjust it. Funds are held the moment you request a withdrawal so your balance always reflects reality.', 5),
('Do you support custom projects?',
 'Absolutely — beyond our listed services we take on bespoke web, mobile and growth projects. Contact us with your brief.', 6);

INSERT INTO projects (title, slug, client, category, short_desc, description, tech_stack, completed_on, is_featured) VALUES
('Northwind Bazar — E-commerce',  'northwind-bazar',  'Northwind Ltd', 'Web',
 'Multi-vendor marketplace with 12k SKUs and integrated bKash checkout.',
 'A full-stack marketplace built on PHP and MySQL with a custom admin, vendor portals, and a live inventory engine. Handles 4k orders/month at peak.',
 'PHP, MySQL, Vue, bKash', '2025-09-12', 1),
('Linea Studio — Brand Site',     'linea-studio',     'Linea Studio',  'Web',
 'Award-style portfolio site with custom motion and a CMS for the team.',
 'Designed and developed in 4 weeks with a hand-built CMS so the design team can publish projects without engineering involvement.',
 'PHP, GSAP, Tailwind', '2025-07-30', 1),
('Pulse Health — Patient App',    'pulse-health',     'Pulse Health',  'Mobile',
 'Cross-platform patient app with appointment booking and chat.',
 'Native-feel Android & iOS app with offline-first storage, secure chat, and a doctor-side web portal.',
 'Flutter, Node.js, MongoDB', '2025-11-05', 1),
('GreenLeaf — SEO Growth',        'greenleaf-seo',    'GreenLeaf',     'Growth',
 'Moved a sustainability brand from page 4 to top-3 in 60 days.',
 'Technical SEO overhaul, 28-piece content sprint and outreach. Organic traffic up 312% in three months.',
 'GSC, Ahrefs, Screaming Frog', '2025-10-18', 0);

INSERT INTO seo_pages (page_key, meta_title, meta_desc, meta_keywords) VALUES
('home',     'SoftBiz — Software with Built-in Rewards', 'Modern software services with referral points and wallet payments.', 'software, web, mobile, referral'),
('about',    'About SoftBiz', 'Who we are and how the SoftBiz reward economy works.', 'about, softbiz, team'),
('services', 'Our Services', 'Web development, mobile apps, UI/UX design and digital marketing.', 'services, web development, mobile apps'),
('portfolio','Our Work',    'Selected case studies and projects we have delivered.', 'portfolio, case studies, projects'),
('pricing',  'Pricing',     'Transparent pricing for every service we offer.', 'pricing, plans, cost'),
('blog',     'Blog',        'Notes from the SoftBiz team on engineering and growth.', 'blog, articles, software'),
('faq',      'FAQ',         'Common questions about our services, points and wallet.', 'faq, questions, help'),
('contact',  'Contact Us',  'Get in touch with the SoftBiz team.', 'contact, support, hire');

INSERT INTO menu_items (location, label, url, sort_order) VALUES
('header','Home',      '/index.php',     1),
('header','About',     '/about.php',     2),
('header','Services',  '/services.php',  3),
('header','Portfolio', '/portfolio.php', 4),
('header','Pricing',   '/pricing.php',   5),
('header','Blog',      '/blog.php',      6),
('header','FAQ',       '/faq.php',       7),
('header','Contact',   '/contact.php',   8),
('footer','About Us',  '/about.php',     1),
('footer','Services',  '/services.php',  2),
('footer','Portfolio', '/portfolio.php', 3),
('footer','Blog',      '/blog.php',      4),
('footer','Privacy',   '/privacy.php',   5),
('footer','Terms',     '/terms.php',     6),
('footer','FAQ',       '/faq.php',       7),
('footer','Contact',   '/contact.php',   8);

-- Pages (WYSIWYG content)
INSERT INTO pages (slug, title, subtitle, body_html) VALUES
('about', 'About SoftBiz',
 'Engineering not templates — and rewards on every order.',
 '<p>SoftBiz builds modern software for ambitious teams. We work on websites, mobile apps, design systems, and growth campaigns. Every project is hand-crafted by senior engineers — no templates, no shortcuts.</p>
<p>What makes us different is the <strong>reward economy</strong> built into every order. Refer a friend and you earn points automatically. Convert those points to wallet credit you can spend on any service, or withdraw via bKash, Nagad or bank transfer.</p>
<h3>Our values</h3>
<ul>
  <li><strong>Ship fast.</strong> Weekly demos, no ceremony, results you can see.</li>
  <li><strong>Be transparent.</strong> Fixed quotes, live progress, no surprise invoices.</li>
  <li><strong>Stay on.</strong> Free 30-day post-launch support on every project.</li>
</ul>'),
('contact', 'Get in touch',
 'Tell us about your project — we usually reply within a business day.',
 '<p>The fastest way to reach us is the form below, but you can also drop us a line directly:</p>
<ul>
  <li><strong>Email:</strong> support@softbiz.test</li>
  <li><strong>Phone:</strong> +880 1700-000000</li>
  <li><strong>Hours:</strong> Sun–Thu, 10am–6pm BDT</li>
</ul>'),
('privacy', 'Privacy Policy',
 'How we collect, use, and protect your information.',
 '<h3>1. Information we collect</h3>
<p>When you register on SoftBiz we collect your name, email, phone (optional), and a hashed password. We also log the IP address used at signup to detect fraudulent referral chains.</p>
<h3>2. How we use it</h3>
<p>Your information is used to deliver the services you order, process payments and refunds, send order updates, and award referral points. We never sell or rent your data to third parties.</p>
<h3>3. Cookies</h3>
<p>We use a single session cookie to keep you logged in. We do not use third-party tracking or advertising cookies.</p>
<h3>4. Your rights</h3>
<p>You can request a copy of your data, or have your account deleted, at any time by contacting support@softbiz.test.</p>'),
('terms', 'Terms of Service',
 'The rules of the road for using SoftBiz.',
 '<h3>1. Acceptance of terms</h3>
<p>By using SoftBiz, you agree to these terms. If you do not agree, please do not register or place an order.</p>
<h3>2. Account responsibility</h3>
<p>You are responsible for the security of your account credentials.</p>
<h3>3. Payments and refunds</h3>
<p>All prices are in Bangladeshi Taka unless stated otherwise. Pending orders can be cancelled with a full refund.</p>
<h3>4. Referrals and points</h3>
<p>Referral points are awarded only for genuine, unique signups. Fraudulent referrals will be voided.</p>');

-- ============================================================
--  SEED — Site Content (editable section copy)
-- ============================================================
INSERT INTO site_content (ckey, cvalue, label, section) VALUES
-- Home > About teaser
('home_about_tag',     'About us',                                   'Kicker tag',         'home_about'),
('home_about_title',   'SoftBiz — engineering, not templates.',      'Heading',            'home_about'),
('home_about_cta',     'More about us →',                            'CTA button label',   'home_about'),
-- Home > Services
('home_services_tag',     'What we do',                              'Kicker tag',         'home_services'),
('home_services_title',   'Services that ship.',                     'Heading',            'home_services'),
('home_services_sub',     'Hand-crafted software, design and growth — every project is built by senior engineers and earns you reward points.', 'Sub-heading', 'home_services'),
-- Home > Why choose us
('home_why_tag',          'Why choose us',                           'Kicker tag',         'home_why'),
('home_why_title',        'Six reasons teams stay with us.',         'Heading',            'home_why'),
('home_why_sub',          '',                                        'Sub-heading',        'home_why'),
-- Home > Projects
('home_projects_tag',     'Selected work',                           'Kicker tag',         'home_projects'),
('home_projects_title',   'Recent projects.',                        'Heading',            'home_projects'),
('home_projects_sub',     'A snapshot of what we''ve shipped lately — explore each case study for the details.', 'Sub-heading', 'home_projects'),
('home_projects_cta',     'View all projects →',                     'CTA button label',   'home_projects'),
-- Home > Testimonials
('home_testi_tag',        'Client voices',                           'Kicker tag',         'home_testimonials'),
('home_testi_title',      'What people say.',                        'Heading',            'home_testimonials'),
('home_testi_sub',        '',                                        'Sub-heading',        'home_testimonials'),
-- Home > FAQ
('home_faq_tag',          'FAQ',                                     'Kicker tag',         'home_faq'),
('home_faq_title',        'Frequently asked.',                       'Heading',            'home_faq'),
('home_faq_cta',          'All questions →',                         'CTA button label',   'home_faq'),
-- Home > Final CTA
('home_cta_title',        'Ready to build something good?',          'Heading',            'home_cta'),
('home_cta_sub',          'Sign up, get a referral code, and start earning points the moment someone you invite registers.', 'Sub-heading', 'home_cta'),
('home_cta_primary',      'Create your account',                     'Primary button',     'home_cta'),
('home_cta_secondary',    'Or just say hi →',                        'Secondary button',   'home_cta'),
-- Counter strip
('counter_users',         'Happy clients',                           'Stat label',         'counters'),
('counter_orders',        'Orders processed',                        'Stat label',         'counters'),
('counter_projects',      'Projects delivered',                      'Stat label',         'counters'),
('counter_referrals',     'Referrals rewarded',                      'Stat label',         'counters'),
-- Services page
('services_tag',          'Catalogue',                               'Kicker tag',         'services_page'),
('services_title',        'Our services',                            'Heading',            'services_page'),
('services_sub',          'Pick what you need — every order earns reward points.', 'Sub-heading', 'services_page'),
-- Portfolio page
('portfolio_tag',         'Our work',                                'Kicker tag',         'portfolio_page'),
('portfolio_title',       'Selected projects.',                      'Heading',            'portfolio_page'),
('portfolio_sub',         'Case studies from web, mobile and growth engagements we''ve shipped.', 'Sub-heading', 'portfolio_page'),
-- Pricing page
('pricing_tag',           'Transparent pricing',                     'Kicker tag',         'pricing_page'),
('pricing_title',         'Honest rates. Real value.',               'Heading',            'pricing_page'),
('pricing_sub',           'Pricing is shown to registered members. Sign up free to see exact prices and pay with wallet credit or referral points.', 'Sub-heading', 'pricing_page'),
-- FAQ page
('faq_tag',               'FAQ',                                     'Kicker tag',         'faq_page'),
('faq_title',             'Frequently asked questions.',             'Heading',            'faq_page'),
('faq_sub',               'Can''t find what you''re looking for?',   'Sub-heading',        'faq_page');

-- ============================================================
--  DONE.  Login: admin@softbiz.test / Admin@123
-- ============================================================

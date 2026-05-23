-- ============================================================
--  SoftBiz — V4 Migration (editable site content + pending payments)
--  Safe to re-run.  Adds:
--    - orders.payment_status ENUM gets 'pending' value
--    - site_content table (key/value editable copy per section)
--    - settings: theme_heading_color, theme_body_color, theme_muted_color,
--                theme_link_color, theme_font_mono
--    - seeded copy for every public-page section
--
--  HOW TO IMPORT:
--    mysql -u root -p softbiz < database/upgrade_v4.sql
-- ============================================================
USE softbiz;

-- ------------------------------------------------------------
--  1.  Extend payment_status to include 'pending'
--      (pending = order created, awaiting payment)
--      ALTER MODIFY is idempotent: rewriting the same ENUM
--      definition is a no-op when the column already matches.
-- ------------------------------------------------------------
ALTER TABLE orders MODIFY payment_status
  ENUM('pending','unpaid','paid','failed','refunded')
  NOT NULL DEFAULT 'pending';

-- Existing 'unpaid' rows that have never had a successful payment record
-- should be moved to 'pending' so the new UI is consistent.
UPDATE orders o
   SET o.payment_status = 'pending'
 WHERE o.payment_status = 'unpaid'
   AND NOT EXISTS (
       SELECT 1 FROM payments p
        WHERE p.order_id = o.id AND p.status = 'success'
   );

-- ------------------------------------------------------------
--  2.  Site content table — key/value editable copy
--      Stored as plain text (subtitles, headings, CTAs, blurbs).
--      Larger rich-text blocks still go in the `pages` table.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_content (
  ckey      VARCHAR(80)  PRIMARY KEY,
  cvalue    TEXT NOT NULL,
  label     VARCHAR(160) DEFAULT NULL,   -- friendly label for the admin
  section   VARCHAR(60)  DEFAULT NULL,   -- groups keys in the admin UI
  updated_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed copy for every visible section on the public site
INSERT IGNORE INTO site_content (ckey, cvalue, label, section) VALUES
-- About teaser (home page)
('home_about_tag',     'About us',                                   'Kicker tag',         'home_about'),
('home_about_title',   'SoftBiz — engineering, not templates.',      'Heading',            'home_about'),
('home_about_cta',     'More about us →',                            'CTA button label',   'home_about'),

-- Services section
('home_services_tag',     'What we do',                              'Kicker tag',         'home_services'),
('home_services_title',   'Services that ship.',                     'Heading',            'home_services'),
('home_services_sub',     'Hand-crafted software, design and growth — every project is built by senior engineers and earns you reward points.', 'Sub-heading', 'home_services'),

-- Why-choose-us
('home_why_tag',          'Why choose us',                           'Kicker tag',         'home_why'),
('home_why_title',        'Six reasons teams stay with us.',         'Heading',            'home_why'),
('home_why_sub',          '',                                        'Sub-heading',        'home_why'),

-- Projects
('home_projects_tag',     'Selected work',                           'Kicker tag',         'home_projects'),
('home_projects_title',   'Recent projects.',                        'Heading',            'home_projects'),
('home_projects_sub',     'A snapshot of what we''ve shipped lately — explore each case study for the details.', 'Sub-heading', 'home_projects'),
('home_projects_cta',     'View all projects →',                     'CTA button label',   'home_projects'),

-- Testimonials
('home_testi_tag',        'Client voices',                           'Kicker tag',         'home_testimonials'),
('home_testi_title',      'What people say.',                        'Heading',            'home_testimonials'),
('home_testi_sub',        '',                                        'Sub-heading',        'home_testimonials'),

-- FAQ
('home_faq_tag',          'FAQ',                                     'Kicker tag',         'home_faq'),
('home_faq_title',        'Frequently asked.',                       'Heading',            'home_faq'),
('home_faq_cta',          'All questions →',                         'CTA button label',   'home_faq'),

-- Final CTA card
('home_cta_title',        'Ready to build something good?',          'Heading',            'home_cta'),
('home_cta_sub',          'Sign up, get a referral code, and start earning points the moment someone you invite registers.', 'Sub-heading', 'home_cta'),
('home_cta_primary',      'Create your account',                     'Primary button',     'home_cta'),
('home_cta_secondary',    'Or just say hi →',                        'Secondary button',   'home_cta'),

-- Counter strip labels
('counter_users',         'Happy clients',                           'Stat label',         'counters'),
('counter_orders',         'Orders processed',                       'Stat label',         'counters'),
('counter_projects',       'Projects delivered',                     'Stat label',         'counters'),
('counter_referrals',      'Referrals rewarded',                     'Stat label',         'counters'),

-- Services page
('services_tag',           'Catalogue',                              'Kicker tag',         'services_page'),
('services_title',         'Our services',                           'Heading',            'services_page'),
('services_sub',           'Pick what you need — every order earns reward points.', 'Sub-heading', 'services_page'),

-- Portfolio
('portfolio_tag',          'Our work',                               'Kicker tag',         'portfolio_page'),
('portfolio_title',        'Selected projects.',                     'Heading',            'portfolio_page'),
('portfolio_sub',          'Case studies from web, mobile and growth engagements we''ve shipped.', 'Sub-heading', 'portfolio_page'),

-- Pricing page
('pricing_tag',            'Transparent pricing',                    'Kicker tag',         'pricing_page'),
('pricing_title',          'Honest rates. Real value.',              'Heading',            'pricing_page'),
('pricing_sub',            'Pricing is shown to registered members. Sign up free to see exact prices and pay with wallet credit or referral points.', 'Sub-heading', 'pricing_page'),

-- FAQ page
('faq_tag',                'FAQ',                                    'Kicker tag',         'faq_page'),
('faq_title',              'Frequently asked questions.',            'Heading',            'faq_page'),
('faq_sub',                'Can''t find what you''re looking for? Drop us a note.', 'Sub-heading', 'faq_page');

-- ------------------------------------------------------------
--  3.  Extra theme tokens for color & font control
-- ------------------------------------------------------------
INSERT IGNORE INTO settings (skey, svalue) VALUES
  ('theme_heading_color', '#e9efe5'),
  ('theme_body_color',    '#e9efe5'),
  ('theme_muted_color',   '#7a8480'),
  ('theme_link_color',    '#c6f24e'),
  ('theme_font_mono',     'JetBrains Mono');

-- ============================================================
--  Done.  Restart your browser to see the new pending status.
-- ============================================================

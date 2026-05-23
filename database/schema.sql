-- ============================================================
--  SoftBiz — Software Business Platform
--  MySQL Schema + Seed Data
--  Engine: InnoDB / utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS softbiz
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE softbiz;

SET FOREIGN_KEY_CHECKS = 0;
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

-- ------------------------------------------------------------
--  users
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
--  admins
-- ------------------------------------------------------------
CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(160) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  lock_until    DATETIME DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  categories
-- ------------------------------------------------------------
CREATE TABLE categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  slug       VARCHAR(140) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  services
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
--  orders
-- ------------------------------------------------------------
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
  payment_status  ENUM('unpaid','paid','failed','refunded')
                    NOT NULL DEFAULT 'unpaid',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_service FOREIGN KEY (service_id)
      REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  payments
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
--  referrals
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
--  wallet_transactions
-- ------------------------------------------------------------
CREATE TABLE wallet_transactions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  type        ENUM('credit','debit') NOT NULL,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reason      VARCHAR(180) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wtx_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  withdrawals
-- ------------------------------------------------------------
CREATE TABLE withdrawals (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  method      VARCHAR(40) NOT NULL,
  account_info VARCHAR(160) NOT NULL,
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note  VARCHAR(255) DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wd_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  blogs
-- ------------------------------------------------------------
CREATE TABLE blogs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  slug        VARCHAR(220) NOT NULL UNIQUE,
  body        MEDIUMTEXT,
  image       VARCHAR(255) DEFAULT NULL,
  status      ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  settings  (key/value config store)
-- ------------------------------------------------------------
CREATE TABLE settings (
  skey   VARCHAR(60) PRIMARY KEY,
  svalue VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  notifications
-- ------------------------------------------------------------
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
--  SEED DATA
-- ============================================================

-- Admin (password: Admin@123)
INSERT INTO admins (name, email, password) VALUES
('Super Admin', 'admin@softbiz.test',
 '$2y$10$6Ayw64MsRocTAhEy4TCtDuuDslm0VVVJU9uek.GEkteUGpZmP0eim');

-- Settings
INSERT INTO settings (skey, svalue) VALUES
('site_name',            'SoftBiz'),
('points_per_referral',  '10'),
('points_value_units',   '100'),   -- 100 points
('points_value_bdt',     '20'),    -- == BDT 20
('min_withdraw',         '500'),
('referral_auto_approve','1'),
('currency',             'BDT'),
('contact_email',        'support@softbiz.test'),
('contact_phone',        '+880 1700-000000');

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

-- Demo users (password for both: User@123)
INSERT INTO users (name,email,phone,password,referral_code,points,wallet_balance,signup_ip) VALUES
('Demo User','user@softbiz.test','+8801710000001',
 '$2y$10$nOfXyYZrwMyAuh0.sKlNNu2zPmiecNoVG71v7pipAbLj1wER8DcvK','SOFTAB12',150,300.00,'127.0.0.1'),
('Ayesha Rahman','ayesha@softbiz.test','+8801710000002',
 '$2y$10$nOfXyYZrwMyAuh0.sKlNNu2zPmiecNoVG71v7pipAbLj1wER8DcvK','SOFTCD34',0,0.00,'127.0.0.1');

-- Blog
INSERT INTO blogs (title,slug,body,status) VALUES
('Why Every Business Needs a Website in 2026','why-business-website',
 'A strong online presence is no longer optional. In this post we explore how a professional website builds trust, generates leads, and scales your brand.','published'),
('Referral Marketing: Turn Customers into Promoters','referral-marketing',
 'Referral programs are one of the highest-ROI growth channels. Learn how our wallet and points system rewards loyal customers.','published');

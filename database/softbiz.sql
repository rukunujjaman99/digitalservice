-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 23, 2026 at 07:15 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `softbiz`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password` varchar(255) NOT NULL,
  `failed_logins` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `lock_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `failed_logins`, `lock_until`, `created_at`) VALUES
(1, 'Super Admin', 'admin@softbiz.test', '$2y$10$6Ayw64MsRocTAhEy4TCtDuuDslm0VVVJU9uek.GEkteUGpZmP0eim', 0, NULL, '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `body` mediumtext DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `created_at`) VALUES
(1, 'Web Development', 'web-development', '2026-05-21 04:53:13'),
(2, 'Mobile Apps', 'mobile-apps', '2026-05-21 04:53:13'),
(3, 'UI UX Design', 'ui-ux-design', '2026-05-21 04:53:13'),
(4, 'Digital Marketing', 'digital-marketing', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(10) UNSIGNED NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `sort_order`, `status`, `created_at`) VALUES
(1, 'How referral works?', 'Share referral code and earn rewards.', 1, 'active', '2026-05-21 04:53:13'),
(2, 'Can I use wallet balance?', 'Yes, wallet balance can be used.', 2, 'active', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `features`
--

CREATE TABLE `features` (
  `id` int(10) UNSIGNED NOT NULL,
  `icon` varchar(10) DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `features`
--

INSERT INTO `features` (`id`, `icon`, `title`, `description`, `sort_order`, `status`, `created_at`) VALUES
(1, '⚡', 'Fast Delivery', 'Fast project delivery', 1, 'active', '2026-05-21 04:53:13'),
(2, '🛡', 'Secure Code', 'Secure coding standard', 2, 'active', '2026-05-21 04:53:13'),
(3, '🚀', 'Modern Design', 'Modern user experience', 3, 'active', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `hero_slides`
--

CREATE TABLE `hero_slides` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(300) DEFAULT NULL,
  `cta_label` varchar(60) DEFAULT NULL,
  `cta_url` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_slides`
--

INSERT INTO `hero_slides` (`id`, `title`, `subtitle`, `cta_label`, `cta_url`, `image`, `sort_order`, `status`, `created_at`) VALUES
(1, 'Software That Pays You Back', 'Build with us and earn rewards.', 'Browse Services', '/services.php', 'hero_1779508488_7904.jpg', 1, 'active', '2026-05-21 04:53:13'),
(2, 'Engineering Not Templates', 'Custom crafted applications.', 'See Portfolio', '/portfolio.php', 'hero_1779508501_3843.jpg', 2, 'active', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `media`
--

CREATE TABLE `media` (
  `id` int(10) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `alt_text` varchar(255) DEFAULT NULL,
  `size_bytes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `width` int(10) UNSIGNED DEFAULT NULL,
  `height` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `media`
--

INSERT INTO `media` (`id`, `filename`, `alt_text`, `size_bytes`, `width`, `height`, `created_at`) VALUES
(1, 'og_1779339778_3226.png', 'og', 81829, 195, 204, '2026-05-21 05:02:58'),
(2, 'proj_cover_1779340588_7962.png', 'proj_cover', 635148, 1907, 921, '2026-05-21 05:16:28'),
(3, 'proj_cover_1779340637_1411.png', 'proj_cover', 635148, 1907, 921, '2026-05-21 05:17:17'),
(4, 'hero_1779341768_5827.jpg', 'hero', 2633927, 4608, 3072, '2026-05-21 05:36:08'),
(5, 'hero_1779341800_3296.jpg', 'hero', 893380, 3370, 2527, '2026-05-21 05:36:40'),
(6, 'proj_cover_1779508333_8323.png', 'proj_cover', 635148, 1907, 921, '2026-05-23 03:52:13'),
(7, 'hero_1779508488_7904.jpg', 'hero', 4783716, 6720, 4480, '2026-05-23 03:54:48'),
(8, 'hero_1779508501_3843.jpg', 'hero', 893380, 3370, 2527, '2026-05-23 03:55:01');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `location` enum('header','footer') NOT NULL,
  `label` varchar(80) NOT NULL,
  `url` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 'Welcome to SoftBiz! Your referral code is SOFTDF07', 1, '2026-05-21 05:04:25'),
(2, 1, 'Admin adjusted your points by 500.', 1, '2026-05-21 05:07:01'),
(3, 1, 'Converted 500 points to ৳100.00 wallet credit.', 1, '2026-05-21 05:08:49'),
(4, 1, 'Withdraw request of ৳100.00 submitted.', 1, '2026-05-21 05:10:32'),
(5, 1, 'Payment received for order ORD2605214B011 (৳23,000.00).', 1, '2026-05-21 05:29:48'),
(6, 2, 'Welcome bonus: 52 points have been credited to your account.', 1, '2026-05-21 09:14:38'),
(7, 2, 'Welcome to SoftBiz! Your referral code is SOFTEBE8 — you\'ve also been credited with 52 welcome points.', 1, '2026-05-21 09:14:38'),
(8, 1, 'Your referral was approved — you earned 0 points!', 1, '2026-05-21 09:16:03'),
(9, 1, 'Your withdrawal of ৳100.00 was approved and processed.', 1, '2026-05-21 09:28:30'),
(10, 1, 'Payment received for order ORD26052121E06 (৳23,000.00).', 1, '2026-05-21 10:58:43'),
(11, 1, 'Admin adjusted your points by 700.', 0, '2026-05-23 03:47:07'),
(12, 1, 'Converted 700 points to ৳140.00 wallet credit.', 0, '2026-05-23 03:47:30'),
(13, 1, 'Withdraw request of ৳100.00 submitted.', 0, '2026-05-23 03:47:48');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_no` varchar(30) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED DEFAULT NULL,
  `service_title` varchar(160) NOT NULL,
  `base_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `points_used` int(11) NOT NULL DEFAULT 0,
  `wallet_used` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `final_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `order_status` enum('pending','processing','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_no`, `user_id`, `service_id`, `service_title`, `base_price`, `points_used`, `wallet_used`, `discount`, `final_amount`, `order_status`, `payment_status`, `created_at`) VALUES
(1, 'ORD2605214B011', 1, 1, 'Business Website', 23000.00, 0, 0.00, 0.00, 23000.00, 'processing', 'paid', '2026-05-21 05:29:36'),
(2, 'ORD26052172BA7', 1, 1, 'Business Website', 23000.00, 0, 0.00, 0.00, 23000.00, 'pending', 'failed', '2026-05-21 10:38:18'),
(3, 'ORD26052121E06', 1, 1, 'Business Website', 23000.00, 0, 0.00, 0.00, 23000.00, 'processing', 'paid', '2026-05-21 10:58:34'),
(4, 'ORD26052342EBD', 1, 2, 'Ecommerce Website', 60000.00, 0, 0.00, 0.00, 60000.00, 'pending', 'failed', '2026-05-23 03:30:04'),
(5, 'ORD2605233C9E2', 1, 1, 'Business Website', 23000.00, 0, 0.00, 0.00, 23000.00, 'pending', '', '2026-05-23 03:50:04');

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(300) DEFAULT NULL,
  `body_html` mediumtext DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `gateway` varchar(40) NOT NULL,
  `txn_id` varchar(80) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('initiated','success','failed','refunded') NOT NULL DEFAULT 'initiated',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `user_id`, `gateway`, `txn_id`, `amount`, `status`, `created_at`) VALUES
(1, 1, 1, 'nagad', 'NAGAD-1105b27179', 23000.00, 'success', '2026-05-21 05:29:48'),
(2, 2, 1, 'sslcommerz', NULL, 23000.00, 'failed', '2026-05-21 10:38:20'),
(3, 3, 1, 'nagad', 'NAGAD-cd4f78e4bb', 23000.00, 'success', '2026-05-21 10:58:43'),
(4, 4, 1, 'bkash', NULL, 60000.00, 'failed', '2026-05-23 03:30:10');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `client` varchar(160) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `short_desc` varchar(500) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `gallery_json` text DEFAULT NULL,
  `tech_stack` varchar(255) DEFAULT NULL,
  `project_url` varchar(255) DEFAULT NULL,
  `completed_on` date DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `title`, `slug`, `client`, `category`, `short_desc`, `description`, `cover_image`, `gallery_json`, `tech_stack`, `project_url`, `completed_on`, `is_featured`, `status`, `created_at`) VALUES
(1, 'Thaimedics', 'thaimedics-9464', 'Thaimedics', 'Web', 'ThaiMedics is a medical tourism and healthcare consultancy platform that helps international patients (especially from Bangladesh) get treatment in Thailand. It provides end-to-end services—from doctor consultation to travel, visa, and accommodation—making the entire medical journey smooth and stress-free.', '✨ Features\r\nClean & Modern Homepage\r\nEasy Navigation Menu\r\nFully Responsive Design\r\nOnline Registration / Lead Form\r\nService-Based Sections\r\nDoctor Appointment\r\nDoctor Live Search\r\nService-Based Sections\r\nHospital Listing System', 'proj_cover_1779508333_8323.png', '[]', 'Wordpress,Php,Mysql', '', '2026-02-02', 0, 'active', '2026-05-21 05:17:17');

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `id` int(10) UNSIGNED NOT NULL,
  `referrer_id` int(10) UNSIGNED NOT NULL,
  `referred_id` int(10) UNSIGNED NOT NULL,
  `points_award` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `referrals`
--

INSERT INTO `referrals` (`id`, `referrer_id`, `referred_id`, `points_award`, `status`, `created_at`) VALUES
(1, 1, 2, 0, 'approved', '2026-05-21 09:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `seo_pages`
--

CREATE TABLE `seo_pages` (
  `id` int(10) UNSIGNED NOT NULL,
  `page_key` varchar(80) NOT NULL,
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_desc` varchar(500) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `og_image` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seo_pages`
--

INSERT INTO `seo_pages` (`id`, `page_key`, `meta_title`, `meta_desc`, `meta_keywords`, `og_image`, `updated_at`) VALUES
(1, 'about', '', '', '', 'og_1779339778_3226.png', '2026-05-21 05:02:58');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `category_id`, `title`, `slug`, `description`, `price`, `discount`, `image`, `is_featured`, `status`, `created_at`) VALUES
(1, 1, 'Business Website', 'business-website', 'Modern responsive business website', 25000.00, 2000.00, NULL, 1, 'active', '2026-05-21 04:53:13'),
(2, 1, 'Ecommerce Website', 'ecommerce-website', 'Complete ecommerce solution', 65000.00, 5000.00, NULL, 1, 'active', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `skey` varchar(60) NOT NULL,
  `svalue` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('contact_email', 'rukunujjaman61@gmail.com'),
('contact_phone', '01887058961'),
('currency', 'BDT'),
('min_withdraw', '100'),
('points_per_referral', '49'),
('points_value_bdt', '20'),
('points_value_units', '100'),
('referral_auto_approve', '1'),
('signup_bonus_points', '52'),
('site_name', 'SoftBiz'),
('theme_accent', '#e3380d'),
('theme_bg', '#000000'),
('theme_body_color', '#e9efe5'),
('theme_font_body', 'DM Sans'),
('theme_font_heading', 'Outfit'),
('theme_font_mono', 'JetBrains Mono'),
('theme_heading_color', '#e9efe5'),
('theme_ink', '#ffffff'),
('theme_link_color', '#116aa2'),
('theme_muted_color', '#ffffff'),
('theme_panel', '#141735'),
('theme_primary', '#ee8b49'),
('theme_secondary', '#7ad4ff');

-- --------------------------------------------------------

--
-- Table structure for table `site_content`
--

CREATE TABLE `site_content` (
  `ckey` varchar(80) NOT NULL,
  `cvalue` text NOT NULL,
  `label` varchar(160) DEFAULT NULL,
  `section` varchar(60) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_content`
--

INSERT INTO `site_content` (`ckey`, `cvalue`, `label`, `section`, `updated_at`) VALUES
('home_about_title', 'SoftBiz — engineering, not templates.', 'Heading', 'home_about', '2026-05-23 03:17:40'),
('home_cta_title', 'Ready to build something good?', 'Heading', 'home_cta', '2026-05-23 03:17:40'),
('home_projects_title', 'Recent projects.', 'Heading', 'home_projects', '2026-05-23 03:17:40'),
('home_services_title', 'Services that ship.', 'Heading', 'home_services', '2026-05-23 03:17:40'),
('home_testi_title', 'What people say.', 'Heading', 'home_testimonials', '2026-05-23 03:17:40');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `designation` varchar(160) DEFAULT NULL,
  `quote` text NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `name`, `designation`, `quote`, `rating`, `image`, `sort_order`, `status`, `created_at`) VALUES
(1, 'Rashed Ahmed', 'CEO', 'Excellent development service.', 5, NULL, 1, 'active', '2026-05-21 04:53:13'),
(2, 'Nadia Karim', 'Founder', 'Highly recommended team.', 5, NULL, 2, 'active', '2026-05-21 04:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `referral_code` varchar(20) NOT NULL,
  `referred_by` int(10) UNSIGNED DEFAULT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `wallet_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `signup_ip` varchar(45) DEFAULT NULL,
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `failed_logins` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `lock_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `referral_code`, `referred_by`, `points`, `wallet_balance`, `signup_ip`, `status`, `reset_token`, `reset_expires`, `failed_logins`, `lock_until`, `created_at`) VALUES
(1, 'Rukunujjaman', 'ruku.globaltrails@gmail.com', '01887058961', '$2y$10$QfGdKWTKjwNvoCTdl2QZTuh4CRjn9FdVZaOsBlyRlsHL9LYlIGpau', 'SOFTDF07', NULL, 0, 40.00, '::1', 'active', NULL, NULL, 0, NULL, '2026-05-21 05:04:25'),
(2, 'Thai Medics', 'thaimedics@gmail.com', '01727379084', '$2y$10$2.wTdtlR0AruITpGgX4oQuYORMSIjL.7p0UwePJM09PG50KszqD22', 'SOFTEBE8', 1, 52, 0.00, '::1', 'active', NULL, NULL, 0, NULL, '2026-05-21 09:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(180) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`id`, `user_id`, `type`, `amount`, `balance_after`, `reason`, `created_at`) VALUES
(1, 1, 'credit', 100.00, 100.00, 'Converted 500 points', '2026-05-21 05:08:49'),
(2, 1, 'debit', 100.00, 0.00, 'Withdraw request (bKash)', '2026-05-21 05:10:32'),
(3, 1, 'credit', 140.00, 140.00, 'Converted 700 points', '2026-05-23 03:47:30'),
(4, 1, 'debit', 100.00, 40.00, 'Withdraw request (Rocket)', '2026-05-23 03:47:48');

-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `method` varchar(40) NOT NULL,
  `account_info` varchar(160) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `withdrawals`
--

INSERT INTO `withdrawals` (`id`, `user_id`, `amount`, `method`, `account_info`, `status`, `admin_note`, `created_at`) VALUES
(1, 1, 100.00, 'bKash', '01887058961', 'approved', 'Approved & paid out', '2026-05-21 05:10:32'),
(2, 1, 100.00, 'Rocket', '01887058961', 'pending', NULL, '2026-05-23 03:47:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `features`
--
ALTER TABLE `features`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hero_slides`
--
ALTER TABLE `hero_slides`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `media`
--
ALTER TABLE `media`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_no` (`order_no`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_service` (`service_id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_order` (`order_id`),
  ADD KEY `idx_payments_user` (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_referred_user` (`referred_id`),
  ADD KEY `idx_referrer` (`referrer_id`),
  ADD KEY `idx_referred` (`referred_id`);

--
-- Indexes for table `seo_pages`
--
ALTER TABLE `seo_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `page_key` (`page_key`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_services_category` (`category_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`skey`);

--
-- Indexes for table `site_content`
--
ALTER TABLE `site_content`
  ADD PRIMARY KEY (`ckey`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `referral_code` (`referral_code`),
  ADD KEY `idx_users_referrer` (`referred_by`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wallet_user` (`user_id`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_withdraw_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `features`
--
ALTER TABLE `features`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `hero_slides`
--
ALTER TABLE `hero_slides`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `media`
--
ALTER TABLE `media`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `seo_pages`
--
ALTER TABLE `seo_pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user_softbiz` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_service_softbiz` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_user_softbiz` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order_softbiz` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_user_softbiz` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referrals`
--
ALTER TABLE `referrals`
  ADD CONSTRAINT `fk_referrals_referred_softbiz` FOREIGN KEY (`referred_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_referrals_referrer_softbiz` FOREIGN KEY (`referrer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `fk_services_category_softbiz` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_referrer_softbiz` FOREIGN KEY (`referred_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `fk_wallet_transactions_user_softbiz` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD CONSTRAINT `fk_withdrawals_user_softbiz` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

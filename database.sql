-- CMS Database Structure
-- Created: 2025

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: cms_system

-- --------------------------------------------------------

-- Table structure for table `users`
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `site_settings`
CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `setting_type` varchar(50) DEFAULT 'text',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `categories`
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text,
  `background_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `products`
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `short_description` text,
  `full_description` longtext,
  `price` decimal(10,2) DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `image_align` enum('none','left','right') DEFAULT 'none',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `category_id` (`category_id`),
  KEY `is_active` (`is_active`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `modules`
CREATE TABLE `modules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text,
  `module_type` enum('rich_text','custom_html','banner','image','slideshow','menu') NOT NULL,
  `module_position` enum('top-module-1','top-module-2','top-module-3','top-module-4','bottom-module-1','bottom-module-2','bottom-module-3','bottom-module-4','footer-module-1','footer-module-2','footer-module-3','footer-module-4') NOT NULL,
  `content` longtext,
  `settings` longtext, -- JSON for module-specific settings
  `background_image` varchar(255) DEFAULT NULL,
  `background_color` varchar(7) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `module_position` (`module_position`),
  KEY `is_active` (`is_active`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `theme_settings`
CREATE TABLE `theme_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_bg_image` varchar(255) DEFAULT NULL,
  `full_bg_color` varchar(7) DEFAULT '#1a269b',
  `store_logo` varchar(255) DEFAULT NULL,
  `login_logo` varchar(255) DEFAULT NULL,
  `admin_logo` varchar(255) DEFAULT NULL,
  `main_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h1_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h1_color` varchar(7) DEFAULT '#ffcc3f',
  `h1_size` int(11) DEFAULT 32,
  `h2_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h2_color` varchar(7) DEFAULT '#ffcc3f',
  `h2_size` int(11) DEFAULT 28,
  `h3_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h3_color` varchar(7) DEFAULT '#ffffff',
  `h3_size` int(11) DEFAULT 24,
  `h4_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h4_color` varchar(7) DEFAULT '#ffffff',
  `h4_size` int(11) DEFAULT 20,
  `h5_font` varchar(100) DEFAULT 'Arial, sans-serif',
  `h5_color` varchar(7) DEFAULT '#ffffff',
  `h5_size` int(11) DEFAULT 16,
  `links_color` varchar(7) DEFAULT '#ffcc3f',
  `product_margin` int(11) DEFAULT 20,
  `product_padding` int(11) DEFAULT 15,
  `category_margin` int(11) DEFAULT 20,
  `category_padding` int(11) DEFAULT 15,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `dashboard_modules`
CREATE TABLE `dashboard_modules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(100) NOT NULL,
  `module_title` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `module_name` (`module_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `visitors`
CREATE TABLE `visitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text,
  `country` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `page_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ip_address` (`ip_address`),
  KEY `visit_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table structure for table `click_tracking`
CREATE TABLE `click_tracking` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `element_id` varchar(100) NOT NULL,
  `element_type` varchar(50) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `click_date` date NOT NULL,
  `click_time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `element_id` (`element_id`),
  KEY `click_date` (`click_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Additional tables for SEO functionality
-- Add these to your existing database.sql file

-- URL Redirects table
CREATE TABLE IF NOT EXISTS `url_redirects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_url` varchar(255) NOT NULL,
  `to_url` varchar(255) NOT NULL,
  `redirect_type` enum('301','302') NOT NULL DEFAULT '301',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `hit_count` int(11) NOT NULL DEFAULT 0,
  `last_accessed` datetime NULL,
  `created_at` datetime NOT NULL,
  `created_by` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `from_url` (`from_url`),
  KEY `is_active` (`is_active`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SEO audit logs table
CREATE TABLE IF NOT EXISTS `seo_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `content_type` enum('product','category','gallery','page') NOT NULL,
  `content_id` int(11) NOT NULL,
  `issue_type` varchar(100) NOT NULL,
  `issue_description` text NOT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `detected_at` datetime NOT NULL,
  `resolved_at` datetime NULL,
  PRIMARY KEY (`id`),
  KEY `content_type_id` (`content_type`,`content_id`),
  KEY `is_resolved` (`is_resolved`),
  KEY `severity` (`severity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Meta templates table
CREATE TABLE IF NOT EXISTS `meta_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `content_type` enum('product','category','gallery','page') NOT NULL,
  `title_template` varchar(255) NOT NULL,
  `description_template` text NOT NULL,
  `keywords_template` varchar(500) NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL,
  PRIMARY KEY (`id`),
  KEY `content_type` (`content_type`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default meta templates
INSERT INTO `meta_templates` (`name`, `content_type`, `title_template`, `description_template`, `keywords_template`, `is_default`, `is_active`, `created_at`) VALUES
('Default Product Template', 'product', '{name} - Buy Online | {site_name}', 'Shop {name} at competitive prices. High quality products with fast shipping and excellent customer service. Order {name} today!', '{name}, buy {name}, {category}, online shopping', 1, 1, NOW()),
('Default Category Template', 'category', '{name} Products - Shop Online | {site_name}', 'Browse our {name} collection. Premium quality products at great prices with free shipping on orders over $50. Shop {name} now!', '{name}, {name} products, shop {name}, buy {name}', 1, 1, NOW()),
('Default Gallery Template', 'gallery', '{name} Gallery - View Photos | {site_name}', 'View our {name} photo gallery. High-quality images showcasing our {name} collection. Browse {name} photos and get inspired!', '{name}, {name} gallery, {name} photos, {name} images', 1, 1, NOW());

-- Add slug columns to existing tables (if not present)
-- Run these ALTER statements if your tables don't already have slug columns

-- ALTER TABLE `products` ADD COLUMN `slug` varchar(255) NULL AFTER `name`;
-- ALTER TABLE `categories` ADD COLUMN `slug` varchar(255) NULL AFTER `name`;
-- ALTER TABLE `galleries` ADD COLUMN `slug` varchar(255) NULL AFTER `name`;

-- Add indexes for slug columns
-- ALTER TABLE `products` ADD INDEX `slug` (`slug`);
-- ALTER TABLE `categories` ADD INDEX `slug` (`slug`);
-- ALTER TABLE `galleries` ADD INDEX `slug` (`slug`);

-- Add meta fields to galleries table if not present
-- ALTER TABLE `galleries` ADD COLUMN `meta_title` varchar(255) NULL AFTER `description`;
-- ALTER TABLE `galleries` ADD COLUMN `meta_description` text NULL AFTER `meta_title`;
-- ALTER TABLE `galleries` ADD COLUMN `meta_keywords` varchar(500) NULL AFTER `meta_description`;

-- Create search terms tracking table
CREATE TABLE IF NOT EXISTS `search_terms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `term` varchar(255) NOT NULL,
  `search_count` int(11) NOT NULL DEFAULT 1,
  `results_count` int(11) NOT NULL DEFAULT 0,
  `first_searched` datetime NOT NULL,
  `last_searched` datetime NOT NULL,
  `ip_address` varchar(45) NULL,
  `user_agent` text NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `term` (`term`),
  KEY `search_count` (`search_count`),
  KEY `last_searched` (`last_searched`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create sitemap entries table for advanced sitemap management
CREATE TABLE IF NOT EXISTS `sitemap_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` varchar(500) NOT NULL,
  `content_type` varchar(50) NOT NULL,
  `content_id` int(11) NULL,
  `priority` decimal(2,1) NOT NULL DEFAULT 0.5,
  `changefreq` enum('always','hourly','daily','weekly','monthly','yearly','never') NOT NULL DEFAULT 'monthly',
  `lastmod` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `url` (`url`),
  KEY `content_type_id` (`content_type`,`content_id`),
  KEY `is_active` (`is_active`),
  KEY `lastmod` (`lastmod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- --------------------------------------------------------
-- Additional SQL tables for the CMS system
-- Add these to your existing database.sql file or run separately

-- Users table for admin panel access
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `email` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','editor','author','subscriber') DEFAULT 'subscriber',
  `status` enum('active','inactive','pending') DEFAULT 'active',
  `avatar` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` timestamp NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table for system configuration
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` longtext,
  `setting_type` enum('string','number','boolean','json','html') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_autoload` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_category` (`category`),
  KEY `idx_autoload` (`is_autoload`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Galleries table for image/media galleries
CREATE TABLE IF NOT EXISTS `galleries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL UNIQUE,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `status` enum('published','draft','private') DEFAULT 'draft',
  `sort_order` int(11) DEFAULT 0,
  `settings` json DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_status` (`status`),
  KEY `idx_sort_order` (`sort_order`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_galleries_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gallery items table for individual gallery media items
CREATE TABLE IF NOT EXISTS `gallery_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `gallery_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `alt_text` varchar(255) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_id` (`gallery_id`),
  KEY `idx_sort_order` (`sort_order`),
  KEY `idx_is_featured` (`is_featured`),
  CONSTRAINT `fk_gallery_items_gallery` FOREIGN KEY (`gallery_id`) REFERENCES `galleries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backup logs table for tracking database backups
CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `backup_type` enum('manual','scheduled','automatic') DEFAULT 'manual',
  `status` enum('completed','failed','in_progress') DEFAULT 'completed',
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_filename` (`filename`),
  KEY `idx_status` (`status`),
  KEY `idx_backup_type` (`backup_type`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_backup_logs_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Themes table for front-end theme management (optional - only if you want database-stored themes)
CREATE TABLE IF NOT EXISTS `themes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL UNIQUE,
  `description` text DEFAULT NULL,
  `version` varchar(20) DEFAULT '1.0.0',
  `author` varchar(100) DEFAULT NULL,
  `theme_path` varchar(255) NOT NULL,
  `preview_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `is_default` tinyint(1) DEFAULT 0,
  `settings` json DEFAULT NULL,
  `requirements` json DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_is_default` (`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: 'admin123' - change this!)
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role`, `status`) VALUES
('admin', 'admin@yoursite.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin', 'active');

-- Insert default settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `category`, `description`) VALUES
('site_name', 'My CMS Website', 'general', 'Website name'),
('site_description', 'A powerful content management system', 'general', 'Website description'),
('admin_email', 'admin@yoursite.com', 'general', 'Administrator email'),
('timezone', 'UTC', 'general', 'Default timezone'),
('meta_keywords', '', 'seo', 'Default meta keywords'),
('meta_description', '', 'seo', 'Default meta description'),
('google_analytics', '', 'seo', 'Google Analytics tracking code'),
('smtp_host', '', 'email', 'SMTP server host'),
('smtp_port', '587', 'email', 'SMTP server port'),
('smtp_username', '', 'email', 'SMTP username'),
('smtp_password', '', 'email', 'SMTP password'),
('active_theme', 'default', 'theme', 'Currently active theme'),
('maintenance_mode', '0', 'system', 'Maintenance mode status');

-- Insert default theme (if using database-stored themes)
INSERT INTO `themes` (`name`, `slug`, `description`, `theme_path`, `is_active`, `is_default`) VALUES
('Default Theme', 'default', 'The default CMS theme', '/themes/default/', 1, 1);
-- --------------------------------------------------------
-- Insert default data
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_type`) VALUES
('site_name', 'My CMS Website', 'text'),
('site_address', '', 'textarea'),
('site_phone', '', 'text'),
('site_email', '', 'email'),
('smtp_host', '', 'text'),
('smtp_port', '587', 'number'),
('smtp_username', '', 'text'),
('smtp_password', '', 'password'),
('smtp_encryption', 'tls', 'text'),
('google_captcha_site_key', '', 'text'),
('google_captcha_secret_key', '', 'text'),
('under_construction', '0', 'boolean'),
('analytics_reset_date', NOW(), 'datetime');

INSERT INTO `theme_settings` (`full_bg_color`) VALUES ('#1a269b');

INSERT INTO `dashboard_modules` (`module_name`, `module_title`, `is_active`, `sort_order`) VALUES
('visitors_week', 'Weekly Visitors', 1, 1),
('order_clicks_week', 'Order Now Clicks', 1, 2),
('products_count', 'Total Products', 1, 3),
('active_modules', 'Active Modules', 1, 4),
('categories_count', 'Total Categories', 1, 5);

COMMIT;
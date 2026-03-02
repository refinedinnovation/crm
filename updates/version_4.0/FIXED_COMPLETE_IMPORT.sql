-- ==========================================
-- RISE CRM - CLIENT ONBOARDING SYSTEM
-- Complete Database Migration - FIXED VERSION
-- Run this single file in phpMyAdmin
-- ==========================================

-- ==========================================
-- STEP 1: DROP EXISTING TABLES (Clean Install)
-- ==========================================
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `rise_onboarding_activity_log`;
DROP TABLE IF EXISTS `rise_onboarding_files`;
DROP TABLE IF EXISTS `rise_client_onboarding_responses`;
DROP TABLE IF EXISTS `rise_client_onboarding`;
DROP TABLE IF EXISTS `rise_onboarding_template_items`;
DROP TABLE IF EXISTS `rise_onboarding_template_sections`;
DROP TABLE IF EXISTS `rise_onboarding_templates`;

SET FOREIGN_KEY_CHECKS = 1;

-- Delete settings if exist
DELETE FROM `rise_settings` WHERE `setting_name` IN ('module_onboarding', 'onboarding_file_max_size', 'onboarding_allowed_file_types', 'onboarding_notify_on_completion');

-- ==========================================
-- STEP 2: CREATE TABLES
-- ==========================================

-- Onboarding Templates Table
CREATE TABLE `rise_onboarding_templates` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `icon` VARCHAR(50) DEFAULT 'check-square',
    `color` VARCHAR(20) DEFAULT '#6690F4',
    `is_active` TINYINT(1) DEFAULT 1,
    `sort_order` INT(11) DEFAULT 0,
    `created_by` INT(11) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NULL,
    `deleted` TINYINT(1) DEFAULT 0,
    INDEX `idx_active` (`is_active`),
    INDEX `idx_deleted` (`deleted`),
    FOREIGN KEY (`created_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Template Sections Table
CREATE TABLE `rise_onboarding_template_sections` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `template_id` INT(11) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `sort_order` INT(11) DEFAULT 0,
    `is_collapsible` TINYINT(1) DEFAULT 1,
    `deleted` TINYINT(1) DEFAULT 0,
    INDEX `idx_template` (`template_id`),
    INDEX `idx_deleted` (`deleted`),
    INDEX `idx_sort` (`template_id`, `sort_order`),
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Template Items Table
CREATE TABLE `rise_onboarding_template_items` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `section_id` INT(11) NOT NULL,
    `template_id` INT(11) NOT NULL,
    `title` VARCHAR(500) NOT NULL,
    `description` TEXT,
    `field_type` VARCHAR(50) NOT NULL DEFAULT 'text',
    `field_options` TEXT,
    `is_required` TINYINT(1) DEFAULT 0,
    `placeholder` VARCHAR(255),
    `validation_rules` VARCHAR(255),
    `allowed_file_types` VARCHAR(255),
    `max_file_size` INT(11) DEFAULT 5120,
    `sort_order` INT(11) DEFAULT 0,
    `deleted` TINYINT(1) DEFAULT 0,
    INDEX `idx_section` (`section_id`),
    INDEX `idx_template` (`template_id`),
    INDEX `idx_deleted` (`deleted`),
    INDEX `idx_sort` (`section_id`, `sort_order`),
    FOREIGN KEY (`section_id`) REFERENCES `rise_onboarding_template_sections`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Client Onboarding (Checklist Instances) Table
CREATE TABLE `rise_client_onboarding` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT(11) NOT NULL,
    `template_id` INT(11) NOT NULL,
    `template_title` VARCHAR(255) NOT NULL,
    `assigned_to` INT(11),
    `due_date` DATE,
    `status` VARCHAR(50) DEFAULT 'not_started',
    `progress_percentage` INT(11) DEFAULT 0,
    `total_items` INT(11) DEFAULT 0,
    `completed_items` INT(11) DEFAULT 0,
    `started_at` DATETIME,
    `completed_at` DATETIME,
    `created_by` INT(11) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME,
    `deleted` TINYINT(1) DEFAULT 0,
    INDEX `idx_client` (`client_id`),
    INDEX `idx_template` (`template_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_deleted` (`deleted`),
    INDEX `idx_assigned` (`assigned_to`),
    FOREIGN KEY (`client_id`) REFERENCES `rise_clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`),
    FOREIGN KEY (`assigned_to`) REFERENCES `rise_users`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Client Onboarding Responses Table
CREATE TABLE `rise_client_onboarding_responses` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL,
    `item_id` INT(11) NOT NULL,
    `item_title` VARCHAR(500) NOT NULL,
    `response` TEXT,
    `file_ids` TEXT,
    `is_completed` TINYINT(1) DEFAULT 0,
    `completed_at` DATETIME,
    `completed_by` INT(11),
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME,
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_item` (`item_id`),
    INDEX `idx_completed` (`is_completed`),
    UNIQUE KEY `unique_response` (`onboarding_id`, `item_id`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`completed_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Onboarding Files Table
CREATE TABLE `rise_onboarding_files` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL,
    `item_id` INT(11),
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_size` INT(11),
    `file_type` VARCHAR(100),
    `uploaded_by` INT(11) NOT NULL,
    `uploaded_at` DATETIME NOT NULL,
    `deleted` TINYINT(1) DEFAULT 0,
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_item` (`item_id`),
    INDEX `idx_deleted` (`deleted`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`uploaded_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Onboarding Activity Log Table
CREATE TABLE `rise_onboarding_activity_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `created_at` DATETIME NOT NULL,
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- STEP 3: INSERT SYSTEM SETTINGS
-- ==========================================

INSERT INTO `rise_settings` (`setting_name`, `setting_value`, `type`, `deleted`)
VALUES
    ('module_onboarding', '1', 'app', 0),
    ('onboarding_file_max_size', '10240', 'app', 0),
    ('onboarding_allowed_file_types', 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip', 'app', 0),
    ('onboarding_notify_on_completion', '1', 'app', 0);

-- ==========================================
-- STEP 4: INSERT TOPLINE SHOPIFY TEMPLATE
-- ==========================================

-- Insert Template
INSERT INTO `rise_onboarding_templates`
    (`title`, `description`, `icon`, `color`, `is_active`, `sort_order`, `created_by`, `created_at`, `deleted`)
VALUES
    ('Topline Member Checklist (Shopify)',
     'Comprehensive onboarding checklist for new Topline members building Shopify stores. Covers setup, backend configuration, assets, and technical requirements.',
     'shopping-cart',
     '#6690F4',
     1,
     0,
     1,
     NOW(),
     0);

SET @template_id = LAST_INSERT_ID();

-- Section 1: Setup & Backend
INSERT INTO `rise_onboarding_template_sections`
    (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES
    (@template_id, 'Setup & Backend', 'Business information, contact details, payment and shipping configuration', 1, 1, 0);

SET @section1_id = LAST_INSERT_ID();

-- Section 1 Items (Using 'title' and 'description' columns)
INSERT INTO `rise_onboarding_template_items`
    (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `sort_order`, `deleted`)
VALUES
    (@section1_id, @template_id, 'Business Name', 'Official name of your business', 'text', 1, 1, 0),
    (@section1_id, @template_id, 'Business Address', 'Complete business address including street, city, state, ZIP', 'textarea', 1, 2, 0),
    (@section1_id, @template_id, 'Business Email', 'Primary contact email for your business', 'email', 1, 3, 0),
    (@section1_id, @template_id, 'Business Phone', 'Primary contact phone number', 'text', 1, 4, 0),
    (@section1_id, @template_id, 'Contact Name', 'Primary contact person name', 'text', 1, 5, 0),
    (@section1_id, @template_id, 'Contact Email', 'Primary contact person email', 'email', 1, 6, 0),
    (@section1_id, @template_id, 'Contact Phone', 'Primary contact person phone', 'text', 1, 7, 0),
    (@section1_id, @template_id, 'Shopify Store URL', 'Your Shopify store URL (e.g., yourstore.myshopify.com)', 'url', 1, 8, 0),
    (@section1_id, @template_id, 'Shopify Admin Access', 'Login credentials or access info for your Shopify admin', 'textarea', 1, 9, 0),
    (@section1_id, @template_id, 'Payment Gateway', 'Which payment gateway are you using? (Shopify Payments, PayPal, Stripe, etc.)', 'text', 1, 10, 0),
    (@section1_id, @template_id, 'Payment Gateway Credentials', 'API keys or login info for payment gateway', 'textarea', 0, 11, 0),
    (@section1_id, @template_id, 'Shipping Zones', 'Which countries/regions do you ship to?', 'textarea', 1, 12, 0),
    (@section1_id, @template_id, 'Shipping Rates', 'Flat rate, calculated, free shipping? Provide details', 'textarea', 1, 13, 0),
    (@section1_id, @template_id, 'Tax Settings', 'Do you charge taxes? Which states/countries?', 'textarea', 1, 14, 0),
    (@section1_id, @template_id, 'Return Policy', 'What is your return/refund policy?', 'textarea', 1, 15, 0),
    (@section1_id, @template_id, 'Privacy Policy URL', 'Link to your privacy policy (or provide text)', 'url', 0, 16, 0),
    (@section1_id, @template_id, 'Terms of Service URL', 'Link to your terms of service (or provide text)', 'url', 0, 17, 0),
    (@section1_id, @template_id, 'Social Media Links', 'Provide links to Facebook, Instagram, Twitter, etc.', 'textarea', 0, 18, 0),
    (@section1_id, @template_id, 'Additional Admin Notes', 'Any additional setup information we should know', 'textarea', 0, 19, 0);

-- Section 2: Info (Brand & Assets)
INSERT INTO `rise_onboarding_template_sections`
    (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES
    (@template_id, 'Info (Brand & Assets)', 'Brand assets, logos, images, and content requirements', 2, 1, 0);

SET @section2_id = LAST_INSERT_ID();

-- Section 2 Items
INSERT INTO `rise_onboarding_template_items`
    (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `allowed_file_types`, `sort_order`, `deleted`)
VALUES
    (@section2_id, @template_id, 'Logo (Primary)', 'Upload your primary logo (transparent PNG preferred, min 500px wide)', 'file', 1, 'png,jpg,jpeg,svg', 1, 0),
    (@section2_id, @template_id, 'Logo (Alternative)', 'Alternative logo version (e.g., white/dark version)', 'file', 0, 'png,jpg,jpeg,svg', 2, 0),
    (@section2_id, @template_id, 'Favicon', 'Favicon for browser tab (32x32px or 64x64px PNG/ICO)', 'file', 1, 'png,ico', 3, 0),
    (@section2_id, @template_id, 'Brand Colors', 'Primary and secondary brand colors (hex codes)', 'text', 1, NULL, 4, 0),
    (@section2_id, @template_id, 'Font Preferences', 'Preferred fonts for headings and body text', 'text', 0, NULL, 5, 0),
    (@section2_id, @template_id, 'Product Images', 'Upload all product images (high resolution, min 1000px)', 'multifile', 1, 'png,jpg,jpeg', 6, 0),
    (@section2_id, @template_id, 'Homepage Banner/Hero Image', 'Main banner image for homepage', 'file', 0, 'png,jpg,jpeg', 7, 0),
    (@section2_id, @template_id, 'About Us Content', 'Provide text for About Us page', 'textarea', 0, NULL, 8, 0);

-- Section 3: Tech Stuff
INSERT INTO `rise_onboarding_template_sections`
    (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES
    (@template_id, 'Tech Stuff', 'Technical integrations and tracking codes', 3, 1, 0);

SET @section3_id = LAST_INSERT_ID();

-- Section 3 Items
INSERT INTO `rise_onboarding_template_items`
    (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `sort_order`, `deleted`)
VALUES
    (@section3_id, @template_id, 'Google Analytics ID', 'Your Google Analytics tracking ID (UA-XXXXXXX-X or G-XXXXXXXXXX)', 'text', 0, 1, 0),
    (@section3_id, @template_id, 'Google Search Console', 'Have you set up Google Search Console? Provide verification code if needed', 'textarea', 0, 2, 0),
    (@section3_id, @template_id, 'Facebook Pixel ID', 'Facebook Pixel ID for tracking (if applicable)', 'text', 0, 3, 0);

-- Section 4: Brain Dump
INSERT INTO `rise_onboarding_template_sections`
    (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES
    (@template_id, 'Brain Dump', 'Additional information, notes, and special requirements', 4, 1, 0);

SET @section4_id = LAST_INSERT_ID();

-- Section 4 Items
INSERT INTO `rise_onboarding_template_items`
    (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `sort_order`, `deleted`)
VALUES
    (@section4_id, @template_id, 'Additional Notes & Requirements', 'Anything else we should know? Special features, integrations, concerns, or ideas you have', 'textarea', 0, 1, 0);

-- ==========================================
-- MIGRATION COMPLETE - VERIFY
-- ==========================================

-- Show results
SELECT 'TABLES CREATED:' AS Status;
SHOW TABLES LIKE 'rise_onboarding%';

SELECT 'TEMPLATE IMPORTED:' AS Status;
SELECT id, title, icon FROM rise_onboarding_templates WHERE deleted = 0;

SELECT 'SECTIONS COUNT:' AS Status;
SELECT COUNT(*) as total_sections FROM rise_onboarding_template_sections WHERE deleted = 0;

SELECT 'ITEMS COUNT:' AS Status;
SELECT COUNT(*) as total_items FROM rise_onboarding_template_items WHERE deleted = 0;

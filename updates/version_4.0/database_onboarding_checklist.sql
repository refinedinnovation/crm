-- Client Onboarding Checklist System
-- Created for Topline Member Onboarding (replacing Contentsnare)

-- ==========================================
-- ONBOARDING CHECKLIST TEMPLATES
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_onboarding_templates` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL COMMENT 'Template name (e.g., "Topline Member Checklist (Shopify)")',
    `description` TEXT COMMENT 'Template description',
    `icon` VARCHAR(50) DEFAULT 'check-square' COMMENT 'Feather icon name',
    `color` VARCHAR(20) DEFAULT '#6690F4' COMMENT 'Template color',
    `is_active` TINYINT(1) DEFAULT 1 COMMENT 'Active status',
    `sort_order` INT(11) DEFAULT 0 COMMENT 'Display order',
    `created_by` INT(11) NOT NULL COMMENT 'User who created template',
    `created_at` DATETIME NOT NULL COMMENT 'Creation timestamp',
    `updated_at` DATETIME NULL COMMENT 'Last update timestamp',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_active` (`is_active`),
    INDEX `idx_deleted` (`deleted`),
    FOREIGN KEY (`created_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- TEMPLATE SECTIONS (Categories/Stages)
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_onboarding_template_sections` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `template_id` INT(11) NOT NULL COMMENT 'Parent template',
    `title` VARCHAR(255) NOT NULL COMMENT 'Section name (e.g., "Setup & Backend", "PREP", "STAGE 1")',
    `description` TEXT COMMENT 'Section description',
    `sort_order` INT(11) DEFAULT 0 COMMENT 'Display order within template',
    `is_collapsible` TINYINT(1) DEFAULT 1 COMMENT 'Can section be collapsed?',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_template` (`template_id`),
    INDEX `idx_deleted` (`deleted`),
    INDEX `idx_sort` (`template_id`, `sort_order`),
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- TEMPLATE ITEMS (Individual Checklist Questions)
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_onboarding_template_items` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `section_id` INT(11) NOT NULL COMMENT 'Parent section',
    `template_id` INT(11) NOT NULL COMMENT 'Parent template (for faster queries)',
    `title` VARCHAR(500) NOT NULL COMMENT 'Question/item title',
    `description` TEXT COMMENT 'Help text/instructions',
    `field_type` VARCHAR(50) NOT NULL DEFAULT 'text' COMMENT 'text, textarea, file, multifile, email, url, date, select, checkbox, radio',
    `field_options` TEXT COMMENT 'JSON: options for select/radio/checkbox fields',
    `is_required` TINYINT(1) DEFAULT 0 COMMENT 'Required field (marked with asterisk)',
    `placeholder` VARCHAR(255) COMMENT 'Placeholder text for input fields',
    `validation_rules` VARCHAR(255) COMMENT 'Validation rules (e.g., "email", "url", "max:500")',
    `allowed_file_types` VARCHAR(255) COMMENT 'For file uploads: "jpg,png,pdf" etc',
    `max_file_size` INT(11) DEFAULT 5120 COMMENT 'Max file size in KB (default 5MB)',
    `sort_order` INT(11) DEFAULT 0 COMMENT 'Display order within section',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_section` (`section_id`),
    INDEX `idx_template` (`template_id`),
    INDEX `idx_deleted` (`deleted`),
    INDEX `idx_sort` (`section_id`, `sort_order`),
    FOREIGN KEY (`section_id`) REFERENCES `rise_onboarding_template_sections`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- CLIENT ONBOARDING INSTANCES
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_client_onboarding` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT(11) NOT NULL COMMENT 'Client this checklist belongs to',
    `template_id` INT(11) NOT NULL COMMENT 'Template used',
    `title` VARCHAR(255) NOT NULL COMMENT 'Checklist instance title',
    `status` VARCHAR(50) DEFAULT 'not_started' COMMENT 'not_started, in_progress, completed',
    `progress_percentage` DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Completion percentage (0.00 to 100.00)',
    `total_items` INT(11) DEFAULT 0 COMMENT 'Total checklist items',
    `completed_items` INT(11) DEFAULT 0 COMMENT 'Completed items count',
    `required_items` INT(11) DEFAULT 0 COMMENT 'Required items count',
    `completed_required_items` INT(11) DEFAULT 0 COMMENT 'Completed required items',
    `assigned_to` INT(11) COMMENT 'Staff member assigned to review',
    `started_at` DATETIME COMMENT 'When client started filling',
    `completed_at` DATETIME COMMENT 'When checklist was 100% completed',
    `due_date` DATE COMMENT 'Optional deadline',
    `created_by` INT(11) NOT NULL COMMENT 'User who created instance',
    `created_at` DATETIME NOT NULL COMMENT 'Creation timestamp',
    `updated_at` DATETIME COMMENT 'Last update timestamp',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_client` (`client_id`),
    INDEX `idx_template` (`template_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_assigned` (`assigned_to`),
    INDEX `idx_deleted` (`deleted`),
    FOREIGN KEY (`client_id`) REFERENCES `rise_clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_id`) REFERENCES `rise_onboarding_templates`(`id`),
    FOREIGN KEY (`assigned_to`) REFERENCES `rise_users`(`id`),
    FOREIGN KEY (`created_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- CLIENT RESPONSES TO CHECKLIST ITEMS
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_client_onboarding_responses` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL COMMENT 'Parent checklist instance',
    `template_item_id` INT(11) NOT NULL COMMENT 'Template item being answered',
    `client_id` INT(11) NOT NULL COMMENT 'Client who submitted',
    `response_text` TEXT COMMENT 'Text response',
    `response_files` TEXT COMMENT 'JSON array of uploaded file paths',
    `is_completed` TINYINT(1) DEFAULT 0 COMMENT 'Has this item been filled?',
    `completed_by` INT(11) COMMENT 'User who completed (client contact)',
    `completed_at` DATETIME COMMENT 'When completed',
    `notes` TEXT COMMENT 'Admin notes on this response',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_template_item` (`template_item_id`),
    INDEX `idx_client` (`client_id`),
    INDEX `idx_completed` (`is_completed`),
    INDEX `idx_deleted` (`deleted`),
    UNIQUE KEY `unique_response` (`onboarding_id`, `template_item_id`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_item_id`) REFERENCES `rise_onboarding_template_items`(`id`),
    FOREIGN KEY (`client_id`) REFERENCES `rise_clients`(`id`),
    FOREIGN KEY (`completed_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- ONBOARDING FILES (Uploaded Documents)
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_onboarding_files` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL COMMENT 'Parent checklist instance',
    `response_id` INT(11) COMMENT 'Associated response (if applicable)',
    `template_item_id` INT(11) COMMENT 'Template item this file belongs to',
    `client_id` INT(11) NOT NULL COMMENT 'Client who uploaded',
    `file_name` VARCHAR(255) NOT NULL COMMENT 'Original filename',
    `file_path` VARCHAR(500) NOT NULL COMMENT 'Stored file path',
    `file_size` INT(11) NOT NULL COMMENT 'File size in bytes',
    `file_type` VARCHAR(100) COMMENT 'MIME type',
    `uploaded_by` INT(11) NOT NULL COMMENT 'User who uploaded',
    `uploaded_at` DATETIME NOT NULL COMMENT 'Upload timestamp',
    `deleted` TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_response` (`response_id`),
    INDEX `idx_client` (`client_id`),
    INDEX `idx_deleted` (`deleted`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`response_id`) REFERENCES `rise_client_onboarding_responses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`template_item_id`) REFERENCES `rise_onboarding_template_items`(`id`),
    FOREIGN KEY (`client_id`) REFERENCES `rise_clients`(`id`),
    FOREIGN KEY (`uploaded_by`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- ONBOARDING ACTIVITY LOG
-- ==========================================

CREATE TABLE IF NOT EXISTS `rise_onboarding_activity_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `onboarding_id` INT(11) NOT NULL COMMENT 'Checklist instance',
    `client_id` INT(11) NOT NULL COMMENT 'Client',
    `user_id` INT(11) COMMENT 'User who performed action',
    `action_type` VARCHAR(100) NOT NULL COMMENT 'created, item_completed, file_uploaded, completed, reopened',
    `action_description` TEXT COMMENT 'Human-readable description',
    `action_data` TEXT COMMENT 'JSON: additional data',
    `created_at` DATETIME NOT NULL COMMENT 'Action timestamp',
    INDEX `idx_onboarding` (`onboarding_id`),
    INDEX `idx_client` (`client_id`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`onboarding_id`) REFERENCES `rise_client_onboarding`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`client_id`) REFERENCES `rise_clients`(`id`),
    FOREIGN KEY (`user_id`) REFERENCES `rise_users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ==========================================
-- SETTINGS & PERMISSIONS
-- ==========================================

-- Add setting to enable/disable onboarding module
INSERT INTO `rise_settings` (`setting_name`, `setting_value`, `type`, `deleted`)
VALUES ('module_onboarding', '1', 'app', 0)
ON DUPLICATE KEY UPDATE `setting_value` = '1';

-- Add setting for onboarding file storage path
INSERT INTO `rise_settings` (`setting_name`, `setting_value`, `type`, `deleted`)
VALUES ('onboarding_files_path', 'files/onboarding/', 'app', 0)
ON DUPLICATE KEY UPDATE `setting_value` = 'files/onboarding/';

-- Add setting for automatic reminders
INSERT INTO `rise_settings` (`setting_name`, `setting_value`, `type`, `deleted`)
VALUES ('onboarding_auto_reminders', '1', 'app', 0)
ON DUPLICATE KEY UPDATE `setting_value` = '1';

-- Add setting for reminder frequency (days)
INSERT INTO `rise_settings` (`setting_name`, `setting_value`, `type`, `deleted`)
VALUES ('onboarding_reminder_days', '3', 'app', 0)
ON DUPLICATE KEY UPDATE `setting_value` = '3';

-- Client-specific mailbox and email template overrides
-- Safe to run multiple times.

CREATE TABLE IF NOT EXISTS `rise_client_mailboxes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `title` varchar(200) NOT NULL,
  `imap_type` enum('general_imap','microsoft_outlook','gmail_imap') NOT NULL DEFAULT 'general_imap',
  `incoming_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `imap_host` varchar(255) DEFAULT NULL,
  `imap_port` int DEFAULT NULL,
  `imap_encryption` varchar(100) DEFAULT NULL,
  `imap_email` varchar(255) DEFAULT NULL,
  `imap_password` text,
  `outgoing_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `email_protocol` enum('mail','smtp') NOT NULL DEFAULT 'smtp',
  `smtp_host` varchar(255) DEFAULT NULL,
  `smtp_port` int DEFAULT NULL,
  `smtp_user` varchar(255) DEFAULT NULL,
  `smtp_pass` text,
  `smtp_security_type` enum('none','tls','ssl') NOT NULL DEFAULT 'tls',
  `from_name` varchar(255) DEFAULT NULL,
  `from_email` varchar(255) DEFAULT NULL,
  `reply_to` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `incoming_enabled` (`incoming_enabled`),
  KEY `outgoing_enabled` (`outgoing_enabled`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `rise_client_email_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `template_name` varchar(100) NOT NULL,
  `language` varchar(20) NOT NULL DEFAULT '',
  `email_subject` text,
  `message` mediumtext,
  `signature` mediumtext,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `template_name` (`template_name`),
  KEY `language` (`language`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `rise_client_mailbox_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_mailbox_id` int NOT NULL DEFAULT '0',
  `client_id` int NOT NULL DEFAULT '0',
  `mailbox_email` varchar(255) DEFAULT NULL,
  `mailbox_title` varchar(200) DEFAULT NULL,
  `run_type` varchar(20) DEFAULT 'cron',
  `status` varchar(20) DEFAULT 'success',
  `total_messages` int NOT NULL DEFAULT '0',
  `unread_messages` int NOT NULL DEFAULT '0',
  `processed_messages` int NOT NULL DEFAULT '0',
  `error_message` text,
  `triggered_by` int NOT NULL DEFAULT '0',
  `executed_at` datetime DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_mailbox_id` (`client_mailbox_id`),
  KEY `client_id` (`client_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

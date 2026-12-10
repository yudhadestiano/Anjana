-- Fase 13: Master Paket Anjana (plans), Order Langganan (subscription_orders), & Akun Platform Owner (platform_users)
CREATE TABLE IF NOT EXISTS `plans` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(40) NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `tagline` VARCHAR(160) NULL,
    `description` TEXT NULL,
    `price_monthly` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `price_yearly` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `trial_days` INT(11) UNSIGNED NOT NULL DEFAULT 14,
    `max_students` INT(11) UNSIGNED NULL,
    `max_teachers` INT(11) UNSIGNED NULL,
    `features_text` TEXT NULL,
    `badge_label` VARCHAR(40) NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plans_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `subscription_orders` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT(11) UNSIGNED NOT NULL,
    `order_code` VARCHAR(40) NOT NULL,
    `plan_code` VARCHAR(40) NOT NULL,
    `billing_cycle` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
    `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('trial_active','pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    `notes` VARCHAR(255) NULL,
    `reviewed_by` INT(11) UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sub_orders_code` (`order_code`),
    KEY `idx_sub_orders_school` (`school_id`),
    CONSTRAINT `fk_sub_orders_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `platform_users` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `nama` VARCHAR(120) NOT NULL,
    `email` VARCHAR(120) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login` DATETIME NULL,
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_platform_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

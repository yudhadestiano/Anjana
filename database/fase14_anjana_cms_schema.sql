-- Fase 14: Master Konten Homepage Anjana (CMS per section & item berulang)
CREATE TABLE IF NOT EXISTS `cms_sections` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(50) NOT NULL,
    `section_title` VARCHAR(100) NOT NULL,
    `content_json` LONGTEXT NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` INT(11) UNSIGNED NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cms_sections_key` (`section_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `cms_items` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(50) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `subtitle` VARCHAR(120) NULL,
    `description` TEXT NULL,
    `icon_class` VARCHAR(80) NULL,
    `link_label` VARCHAR(80) NULL,
    `link_url` VARCHAR(200) NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_cms_items_section` (`section_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fase 12: Fondasi Paket & Status Langganan Sekolah (SaaS Subscription Foundation)
ALTER TABLE `schools`
    ADD COLUMN `plan` VARCHAR(40) NOT NULL DEFAULT 'trial' AFTER `paket_langganan`,
    ADD COLUMN `subscription_status` ENUM('trial','active','past_due','expired') NOT NULL DEFAULT 'trial' AFTER `plan`,
    ADD COLUMN `current_period_end` DATETIME NULL DEFAULT NULL AFTER `subscription_status`,
    ADD COLUMN `subscription_notes` VARCHAR(255) NULL DEFAULT NULL AFTER `current_period_end`;

UPDATE `schools` SET `plan` = COALESCE(NULLIF(`paket_langganan`, ''), 'trial');
UPDATE `schools` SET `subscription_status` = 'active', `current_period_end` = DATE_ADD(NOW(), INTERVAL 365 DAY) WHERE `status` = 'aktif';
UPDATE `schools` SET `subscription_status` = 'trial', `current_period_end` = DATE_ADD(NOW(), INTERVAL 14 DAY) WHERE `status` = 'trial';
UPDATE `schools` SET `plan` = 'enterprise', `paket_langganan` = 'enterprise', `subscription_status` = 'active', `current_period_end` = '2027-12-31 23:59:59' WHERE `id` = 1;

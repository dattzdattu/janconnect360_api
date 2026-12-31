-- Electoral roll import fields for existing Sprint 1-5 databases.
USE `janconnect360`;

ALTER TABLE `polling_parts`
    ADD COLUMN IF NOT EXISTS `village_city` VARCHAR(120) NULL AFTER `booth_name`,
    ADD COLUMN IF NOT EXISTS `taluka` VARCHAR(120) NULL AFTER `village_city`,
    ADD COLUMN IF NOT EXISTS `district` VARCHAR(120) NULL AFTER `taluka`,
    ADD COLUMN IF NOT EXISTS `state` VARCHAR(120) NULL AFTER `district`,
    ADD COLUMN IF NOT EXISTS `pin` VARCHAR(6) NULL AFTER `state`,
    ADD COLUMN IF NOT EXISTS `station_address` VARCHAR(255) NULL AFTER `pin`;

ALTER TABLE `residents`
    ADD COLUMN IF NOT EXISTS `section_name` VARCHAR(160) NULL AFTER `polling_part_id`,
    ADD COLUMN IF NOT EXISTS `relation_type` ENUM('father', 'husband', 'mother', 'other') NULL AFTER `gender_code`,
    ADD COLUMN IF NOT EXISTS `relative_name` VARCHAR(160) NULL AFTER `relation_type`,
    ADD COLUMN IF NOT EXISTS `age` TINYINT UNSIGNED NULL AFTER `date_of_birth`,
    ADD COLUMN IF NOT EXISTS `house_number` VARCHAR(60) NULL AFTER `address`,
    ADD COLUMN IF NOT EXISTS `epic_number` VARCHAR(20) NULL AFTER `identity_status`,
    ADD INDEX IF NOT EXISTS `idx_residents_ws_epic` (`workspace_id`, `epic_number`);

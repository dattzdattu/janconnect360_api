
-- 1. Polling Stations: location & address fields
ALTER TABLE `polling_parts`
  ADD COLUMN `village_city` VARCHAR(120) NULL AFTER `booth_name`,
  ADD COLUMN `taluka` VARCHAR(120) NULL AFTER `village_city`,
  ADD COLUMN `district` VARCHAR(120) NULL AFTER `taluka`,
  ADD COLUMN `state` VARCHAR(120) NULL AFTER `district`,
  ADD COLUMN `pin` VARCHAR(6) NULL AFTER `state`,
  ADD COLUMN `station_address` VARCHAR(255) NULL AFTER `pin`;

-- 2. Residents (Citizens): Electoral Roll & location fields
ALTER TABLE `residents`
  ADD COLUMN `section_name` VARCHAR(160) NULL AFTER `polling_part_id`,
  ADD COLUMN `relation_type` ENUM('father','husband','mother','other') NULL AFTER `gender_code`,
  ADD COLUMN `relative_name` VARCHAR(160) NULL AFTER `relation_type`,
  ADD COLUMN `age` TINYINT UNSIGNED NULL AFTER `date_of_birth`,
  ADD COLUMN `house_number` VARCHAR(60) NULL AFTER `address`;

-- 3. Superadmin (platform_admin) without a fixed workspace_id
ALTER TABLE `users` MODIFY `workspace_id` INT UNSIGNED NULL;
ALTER TABLE `sessions` MODIFY `workspace_id` INT UNSIGNED NULL;
ALTER TABLE `role_grants` MODIFY `workspace_id` INT UNSIGNED NULL;

-- 4. Master Registers: Service Categories & Required Documents
ALTER TABLE `master_values`
  MODIFY `kind` ENUM(
    'case_categories',
    'departments',
    'intake_channels',
    'employment_types',
    'industries',
    'skills',
    'task_types',
    'programme_categories',
    'work_situations',
    'donor_contact_channels',
    'service_categories',
    'required_documents'
  ) NOT NULL;

-- 5. Job Applications: reviewer & review note
ALTER TABLE `job_applications`
  ADD COLUMN `reviewer_user_id` INT UNSIGNED NULL AFTER `status`,
  ADD COLUMN `review_note` VARCHAR(2000) NULL AFTER `reviewer_user_id`;


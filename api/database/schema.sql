-- ============================================================================
-- InfiJanConnect360 — Core PHP API (MySQL / MariaDB Schema)
-- Sprint 1 Foundation + Cases / Requests
-- Engine: InnoDB, utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `janconnect360`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `janconnect360`;

-- ----------------------------------------------------------------------------
-- 1. Access & Configuration
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `workspaces` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(80) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `assembly_name` VARCHAR(160) NOT NULL,
    `assembly_code` VARCHAR(40) NOT NULL,
    `state_name` VARCHAR(100) NOT NULL,
    `district_name` VARCHAR(100) NOT NULL,
    `local_body` VARCHAR(160) NULL,
    `representative_name` VARCHAR(160) NOT NULL,
    `ward_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `polling_part_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `term_start` DATE NULL,
    `term_end` DATE NULL,
    `default_locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Kolkata',
    `status` ENUM('draft', 'active', 'suspended', 'archived') NOT NULL DEFAULT 'active',
    `public_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `public_contact` JSON NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_workspaces_slug` (`slug`),
    UNIQUE KEY `uq_workspaces_assembly_code` (`assembly_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `identity_subject` VARCHAR(200) NOT NULL,
    `display_name` VARCHAR(160) NOT NULL,
    `email` VARCHAR(254) NULL,
    `mobile` VARCHAR(16) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `status` ENUM('invited', 'active', 'suspended', 'deactivated') NOT NULL DEFAULT 'active',
    `office_unit_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_users_ws_subject` (`workspace_id`, `identity_subject`),
    UNIQUE KEY `uq_users_ws_email` (`workspace_id`, `email`),
    UNIQUE KEY `uq_users_email` (`email`),
    CONSTRAINT `fk_users_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `token_jti` VARCHAR(64) NOT NULL,
    `active_role` VARCHAR(40) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `revoked_at` DATETIME(3) NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sessions_jti` (`token_jti`),
    KEY `idx_sessions_user` (`workspace_id`, `user_id`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`workspace_id`, `user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `master_values` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `kind` ENUM(
        'case_categories',
        'departments',
        'intake_channels',
        'employment_types',
        'industries',
        'skills',
        'task_types',
        'programme_categories',
        'work_situations',
        'donor_contact_channels'
    ) NOT NULL,
    `code` VARCHAR(64) NOT NULL,
    `label` VARCHAR(120) NOT NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `internal_note` VARCHAR(1000) NULL,
    `settings` JSON NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_master_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_master_ws_kind_code` (`workspace_id`, `kind`, `code`),
    CONSTRAINT `fk_master_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `master_labels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `master_value_id` INT UNSIGNED NOT NULL,
    `locale` VARCHAR(20) NOT NULL,
    `label` VARCHAR(120) NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_master_labels_ws_mv_loc` (`workspace_id`, `master_value_id`, `locale`),
    CONSTRAINT `fk_master_labels_mv` FOREIGN KEY (`workspace_id`, `master_value_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Geography & Residents
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `geography_nodes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED NULL,
    `node_type` ENUM('country', 'state', 'district', 'assembly', 'local_body', 'ward', 'polling_part', 'locality') NOT NULL,
    `code` VARCHAR(64) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_geo_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_geo_ws_type_code` (`workspace_id`, `node_type`, `code`),
    CONSTRAINT `fk_geo_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_geo_parent` FOREIGN KEY (`workspace_id`, `parent_id`) REFERENCES `geography_nodes` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wards` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `geography_id` INT UNSIGNED NOT NULL,
    `ward_code` VARCHAR(40) NOT NULL,
    `ward_name` VARCHAR(160) NOT NULL,
    `service_zone` VARCHAR(120) NULL,
    `population_total` INT UNSIGNED NULL,
    `household_total` INT UNSIGNED NULL,
    `boundary_geojson` JSON NULL,
    `source_release` VARCHAR(120) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_wards_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_wards_ws_geo` (`workspace_id`, `geography_id`),
    UNIQUE KEY `uq_wards_ws_code` (`workspace_id`, `ward_code`),
    CONSTRAINT `fk_wards_geo` FOREIGN KEY (`workspace_id`, `geography_id`) REFERENCES `geography_nodes` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `polling_parts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `geography_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `part_code` VARCHAR(40) NOT NULL,
    `booth_name` VARCHAR(160) NOT NULL,
    `village_city` VARCHAR(120) NULL,
    `taluka` VARCHAR(120) NULL,
    `district` VARCHAR(120) NULL,
    `state` VARCHAR(120) NULL,
    `pin` VARCHAR(6) NULL,
    `station_address` VARCHAR(255) NULL,
    `eligible_total` INT UNSIGNED NULL,
    `source_release` VARCHAR(120) NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pp_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_pp_ws_ward_id` (`workspace_id`, `ward_id`, `id`),
    UNIQUE KEY `uq_pp_ws_code` (`workspace_id`, `part_code`),
    CONSTRAINT `fk_pp_geo` FOREIGN KEY (`workspace_id`, `geography_id`) REFERENCES `geography_nodes` (`workspace_id`, `id`),
    CONSTRAINT `fk_pp_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_grants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `role_code` ENUM(
        'representative',
        'councillor',
        'office_supervisor',
        'case_officer',
        'data_steward',
        'field_coordinator',
        'citizen',
        'party_admin',
        'platform_admin'
    ) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `scope` ENUM('workspace', 'ward', 'assigned', 'self', 'organisation', 'platform') NOT NULL,
    `approval_reference` VARCHAR(100) NULL,
    `approved_by_user_id` INT UNSIGNED NOT NULL,
    `effective_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `review_on` DATE NULL,
    `expires_at` DATETIME(3) NULL,
    `status` ENUM('pending', 'active', 'revoked', 'expired') NOT NULL DEFAULT 'active',
    `notes` VARCHAR(2000) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_grants_user_status` (`workspace_id`, `user_id`, `status`),
    CONSTRAINT `fk_grants_user` FOREIGN KEY (`workspace_id`, `user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_grants_approver` FOREIGN KEY (`workspace_id`, `approved_by_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_grants_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `residents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `account_user_id` INT UNSIGNED NULL,
    `resident_ref` VARCHAR(40) NOT NULL,
    `display_name` VARCHAR(160) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `polling_part_id` INT UNSIGNED NULL,
    `section_name` VARCHAR(160) NULL,
    `preferred_locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `status` ENUM('active', 'inactive', 'pending', 'archived') NOT NULL DEFAULT 'active',
    `owner_user_id` INT UNSIGNED NULL,
    `gender_code` ENUM('female', 'male', 'nonbinary', 'self_described', 'undisclosed') NULL,
    `relation_type` ENUM('father', 'husband', 'mother', 'other') NULL,
    `relative_name` VARCHAR(160) NULL,
    `gender_self` VARCHAR(120) NULL,
    `date_of_birth` DATE NULL,
    `age` TINYINT UNSIGNED NULL,
    `age_band` VARCHAR(32) NULL,
    `blood_group` VARCHAR(8) NULL,
    `accessibility_note` VARCHAR(1000) NULL,
    `address` VARCHAR(500) NULL,
    `house_number` VARCHAR(60) NULL,
    `pin` VARCHAR(6) NULL,
    `mobile` VARCHAR(16) NULL,
    `email` VARCHAR(254) NULL,
    `emergency_name` VARCHAR(160) NULL,
    `emergency_phone` VARCHAR(16) NULL,
    `identity_status` ENUM('unverified', 'pending', 'verified', 'rejected') NOT NULL DEFAULT 'unverified',
    `epic_number` VARCHAR(20) NULL,
    `photo_file_id` INT UNSIGNED NULL,
    `office_note` VARCHAR(2000) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_residents_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_residents_ws_ref` (`workspace_id`, `resident_ref`),
    UNIQUE KEY `uq_residents_ws_account` (`workspace_id`, `account_user_id`),
    KEY `idx_residents_ws_ward` (`workspace_id`, `ward_id`),
    KEY `idx_residents_ws_epic` (`workspace_id`, `epic_number`),
    CONSTRAINT `fk_residents_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_residents_account` FOREIGN KEY (`workspace_id`, `account_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_residents_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_residents_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_residents_pp_ward` FOREIGN KEY (`workspace_id`, `ward_id`, `polling_part_id`) REFERENCES `polling_parts` (`workspace_id`, `ward_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `purpose` ENUM(
        'service_contact',
        'donor_contact',
        'blood_followup',
        'work_profile',
        'job_application',
        'household_link',
        'outreach',
        'publication'
    ) NOT NULL,
    `target_id` INT UNSIGNED NULL,
    `channel` ENUM('in_app', 'sms', 'whatsapp', 'email', 'phone', 'office') NULL,
    `decision` ENUM('granted', 'revoked') NOT NULL,
    `notice_version` VARCHAR(40) NOT NULL,
    `source` VARCHAR(40) NOT NULL,
    `effective_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `evidence_file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_consents_res_purpose` (`workspace_id`, `resident_id`, `purpose`, `effective_at`),
    CONSTRAINT `fk_consents_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Service Operations — Cases / Requests
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `cases` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `reference` VARCHAR(40) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `intake_id` INT UNSIGNED NOT NULL,
    `landmark` VARCHAR(200) NULL,
    `previous_case_id` INT UNSIGNED NULL,
    `preferred_channel` ENUM('in_app', 'email', 'sms', 'whatsapp', 'phone') NOT NULL DEFAULT 'in_app',
    `description` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `priority` ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    `resident_id` INT UNSIGNED NULL,
    `owner_user_id` INT UNSIGNED NULL,
    `department_id` INT UNSIGNED NULL,
    `department_reference` VARCHAR(100) NULL,
    `status` ENUM('received', 'assigned', 'in_progress', 'referred', 'resolved', 'closed', 'reopened', 'rejected') NOT NULL DEFAULT 'received',
    `follow_up_due_at` DATETIME(3) NULL,
    `resolution_outcome` VARCHAR(2000) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cases_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_cases_ws_ref` (`workspace_id`, `reference`),
    KEY `idx_cases_ws_status_ward` (`workspace_id`, `status`, `ward_id`, `created_at`),
    KEY `idx_cases_ws_owner` (`workspace_id`, `owner_user_id`, `status`),
    CONSTRAINT `fk_cases_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_cases_category` FOREIGN KEY (`workspace_id`, `category_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_intake` FOREIGN KEY (`workspace_id`, `intake_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_department` FOREIGN KEY (`workspace_id`, `department_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_cases_previous` FOREIGN KEY (`workspace_id`, `previous_case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `case_updates` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `case_id` INT UNSIGNED NOT NULL,
    `actor_user_id` INT UNSIGNED NULL,
    `event_type` ENUM(
        'received',
        'assigned',
        'reassigned',
        'status_changed',
        'referral',
        'visit',
        'resolution',
        'closed',
        'reopened',
        'comment',
        'feedback'
    ) NOT NULL,
    `from_status` VARCHAR(32) NULL,
    `to_status` VARCHAR(32) NULL,
    `visibility` ENUM('internal', 'requester') NOT NULL DEFAULT 'requester',
    `note` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_case_updates_case` (`workspace_id`, `case_id`, `created_at`),
    CONSTRAINT `fk_case_updates_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `case_feedback` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `case_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `comment` VARCHAR(1000) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_case_feedback_case` (`workspace_id`, `case_id`),
    CONSTRAINT `fk_case_feedback_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`),
    CONSTRAINT `fk_case_feedback_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `chk_case_feedback_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `case_claims` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `case_id` INT UNSIGNED NOT NULL,
    `secret_digest` VARCHAR(128) NOT NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `revoked_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_case_claims_case` (`workspace_id`, `case_id`),
    CONSTRAINT `fk_case_claims_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Audit, Outbox & Idempotency
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `audit_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `actor_user_id` INT UNSIGNED NULL,
    `action` VARCHAR(80) NOT NULL,
    `resource_type` VARCHAR(64) NOT NULL,
    `resource_id` INT UNSIGNED NULL,
    `outcome` ENUM('success', 'denied', 'failed') NOT NULL,
    `correlation_id` VARCHAR(80) NOT NULL,
    `detail` JSON NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_audit_ws_created` (`workspace_id`, `created_at`),
    KEY `idx_audit_resource` (`workspace_id`, `resource_type`, `resource_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `outbox_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `event_type` VARCHAR(100) NOT NULL,
    `aggregate_type` VARCHAR(64) NOT NULL,
    `aggregate_id` INT UNSIGNED NOT NULL,
    `dedupe_key` VARCHAR(160) NOT NULL,
    `payload` JSON NOT NULL,
    `available_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `processed_at` DATETIME(3) NULL,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_outbox_dedupe` (`workspace_id`, `dedupe_key`),
    KEY `idx_outbox_pending` (`processed_at`, `available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `idempotency_records` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `actor_key` VARCHAR(120) NOT NULL,
    `operation_id` VARCHAR(100) NOT NULL,
    `client_key` VARCHAR(128) NOT NULL,
    `request_digest` VARCHAR(128) NOT NULL,
    `result_reference` VARCHAR(160) NULL,
    `response_status` SMALLINT UNSIGNED NULL,
    `response_body` JSON NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_idem_key` (`workspace_id`, `actor_key`, `operation_id`, `client_key`),
    KEY `idx_idem_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

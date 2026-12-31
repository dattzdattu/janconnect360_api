-- ============================================================================
-- InfiJanConnect360 — Sprint 4 Migration (MySQL / MariaDB)
-- Modules: Development Works, 5/50-Yr Plans, Programmes, Notices,
--          Campaigns, Delivery Simulator
-- ============================================================================

USE `janconnect360`;

-- ----------------------------------------------------------------------------
-- 12. Development Works, Progress & Horizon Plans
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `projects` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `department_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('planned', 'approved', 'in_progress', 'blocked', 'completed', 'cancelled') NOT NULL DEFAULT 'planned',
    `target_on` DATE NOT NULL,
    `completion_pct` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `current_milestone` VARCHAR(160) NULL,
    `funding_source` VARCHAR(160) NULL,
    `approved_budget` DECIMAL(15, 2) NULL,
    `recorded_spend` DECIMAL(15, 2) NULL,
    `implementing_partner` VARCHAR(160) NULL,
    `approval_reference` VARCHAR(100) NULL,
    `completion_target` DATE NULL,
    `details` TEXT NOT NULL,
    `point_geojson` JSON NULL,
    `public_status` ENUM('private', 'published', 'withdrawn') NOT NULL DEFAULT 'private',
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_projects_ws_id` (`workspace_id`, `id`),
    KEY `idx_projects_ws_status_ward` (`workspace_id`, `status`, `ward_id`),
    CONSTRAINT `fk_projects_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_projects_dept` FOREIGN KEY (`workspace_id`, `department_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_projects_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_progress` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `project_id` INT UNSIGNED NOT NULL,
    `inspection_on` DATE NOT NULL,
    `completion_pct` TINYINT UNSIGNED NOT NULL,
    `status` ENUM('planned', 'approved', 'in_progress', 'blocked', 'completed', 'cancelled') NOT NULL,
    `milestone_reached` VARCHAR(160) NULL,
    `next_milestone` VARCHAR(160) NULL,
    `next_target_on` DATE NULL,
    `spend_to_date` DECIMAL(15, 2) NULL,
    `inspection_reference` VARCHAR(100) NULL,
    `issue_severity` ENUM('none', 'low', 'medium', 'high') NULL DEFAULT 'none',
    `evidence_note` TEXT NOT NULL,
    `public_summary` VARCHAR(2000) NULL,
    `publication_status` ENUM('private', 'pending', 'published', 'withdrawn') NOT NULL DEFAULT 'private',
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_pp_ws_project` (`workspace_id`, `project_id`, `inspection_on`),
    CONSTRAINT `fk_pp_project` FOREIGN KEY (`workspace_id`, `project_id`) REFERENCES `projects` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `development_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `horizon` ENUM('years_1_5', 'years_6_15', 'years_16_50') NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `start_year` SMALLINT UNSIGNED NOT NULL,
    `end_year` SMALLINT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `project_id` INT UNSIGNED NULL,
    `indicator` VARCHAR(160) NULL,
    `summary` VARCHAR(4000) NOT NULL,
    `status` ENUM('draft', 'approved', 'published', 'archived') NOT NULL DEFAULT 'draft',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_dp_ws_horizon` (`workspace_id`, `horizon`, `status`),
    CONSTRAINT `fk_dp_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_dp_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_dp_project` FOREIGN KEY (`workspace_id`, `project_id`) REFERENCES `projects` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Community Programmes & Attendance
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `programmes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `programme_area` VARCHAR(120) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('draft', 'scheduled', 'open', 'completed', 'cancelled', 'archived') NOT NULL DEFAULT 'draft',
    `event_on` DATE NOT NULL,
    `start_time` TIME NULL,
    `venue` VARCHAR(240) NULL,
    `capacity` INT UNSIGNED NULL,
    `registration_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `attendance_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `organiser` VARCHAR(160) NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `youtube_url` VARCHAR(2048) NULL,
    `details` TEXT NOT NULL,
    `public_status` ENUM('private', 'published', 'withdrawn') NOT NULL DEFAULT 'private',
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_programmes_ws_id` (`workspace_id`, `id`),
    KEY `idx_prog_ws_status_date` (`workspace_id`, `status`, `event_on`),
    CONSTRAINT `fk_prog_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_prog_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_prog_cat` FOREIGN KEY (`workspace_id`, `category_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `programme_participants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `programme_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `status` ENUM('registered', 'waitlisted', 'attended', 'no_show', 'cancelled') NOT NULL DEFAULT 'registered',
    `checked_in_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pp_once` (`workspace_id`, `programme_id`, `resident_id`),
    CONSTRAINT `fk_part_prog` FOREIGN KEY (`workspace_id`, `programme_id`) REFERENCES `programmes` (`workspace_id`, `id`),
    CONSTRAINT `fk_part_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Notices, Translations, Occurrences & Inbox Reads
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `notices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `category` VARCHAR(64) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `publish_at` DATETIME(3) NOT NULL,
    `repeat_rule` ENUM('none', 'daily', 'weekly', 'monthly') NOT NULL DEFAULT 'none',
    `repeat_until` DATE NULL,
    `message` TEXT NOT NULL,
    `youtube_url` VARCHAR(2048) NULL,
    `status` ENUM('draft', 'scheduled', 'published', 'withdrawn', 'expired') NOT NULL DEFAULT 'draft',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_notices_ws_id` (`workspace_id`, `id`),
    KEY `idx_notices_ws_status` (`workspace_id`, `status`, `ward_id`),
    CONSTRAINT `fk_notices_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_notices_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notice_translations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `notice_id` INT UNSIGNED NOT NULL,
    `locale` VARCHAR(20) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `message` TEXT NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_nt_ws_notice_loc` (`workspace_id`, `notice_id`, `locale`),
    CONSTRAINT `fk_nt_notice` FOREIGN KEY (`workspace_id`, `notice_id`) REFERENCES `notices` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notice_occurrences` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `notice_id` INT UNSIGNED NOT NULL,
    `occurs_at` DATETIME(3) NOT NULL,
    `status` ENUM('pending', 'published', 'skipped', 'cancelled') NOT NULL DEFAULT 'pending',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_no_ws_id` (`workspace_id`, `id`),
    KEY `idx_no_ws_status_time` (`workspace_id`, `status`, `occurs_at`),
    CONSTRAINT `fk_no_notice` FOREIGN KEY (`workspace_id`, `notice_id`) REFERENCES `notices` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_reads` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `notice_occurrence_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `read_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_nr_user_occ` (`workspace_id`, `notice_occurrence_id`, `user_id`),
    CONSTRAINT `fk_nr_occ` FOREIGN KEY (`workspace_id`, `notice_occurrence_id`) REFERENCES `notice_occurrences` (`workspace_id`, `id`),
    CONSTRAINT `fk_nr_user` FOREIGN KEY (`workspace_id`, `user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Campaigns & Delivery Simulator
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `campaigns` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `channels` JSON NOT NULL,
    `whatsapp_template` VARCHAR(100) NULL,
    `scheduled_at` DATETIME(3) NOT NULL,
    `notice_type` VARCHAR(64) NOT NULL,
    `programme_id` INT UNSIGNED NULL,
    `project_id` INT UNSIGNED NULL,
    `service_url` VARCHAR(2048) NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('draft', 'approved', 'scheduled', 'sending', 'completed', 'cancelled') NOT NULL DEFAULT 'draft',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_campaigns_ws_id` (`workspace_id`, `id`),
    KEY `idx_camp_ws_status` (`workspace_id`, `status`),
    CONSTRAINT `fk_camp_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_camp_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `delivery_attempts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `campaign_id` INT UNSIGNED NULL,
    `resident_id` INT UNSIGNED NULL,
    `channel` ENUM('email', 'sms', 'whatsapp', 'in_app') NOT NULL,
    `mode` ENUM('simulation', 'production') NOT NULL DEFAULT 'simulation',
    `scenario` VARCHAR(64) NULL,
    `reference` VARCHAR(100) NULL,
    `message_text` TEXT NULL,
    `provider_message_id` VARCHAR(160) NULL,
    `attempt_no` INT UNSIGNED NOT NULL DEFAULT 1,
    `delivery_key` VARCHAR(120) NOT NULL,
    `status` ENUM('queued', 'sent', 'delivered', 'failed', 'skipped', 'uncertain') NOT NULL DEFAULT 'queued',
    `failure_code` VARCHAR(80) NULL,
    `next_attempt_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_da_key` (`workspace_id`, `delivery_key`),
    KEY `idx_da_ws_campaign` (`workspace_id`, `campaign_id`, `status`),
    CONSTRAINT `fk_da_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

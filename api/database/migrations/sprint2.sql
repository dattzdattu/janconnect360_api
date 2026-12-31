-- ============================================================================
-- InfiJanConnect360 — Sprint 2 Migration (MySQL / MariaDB)
-- Modules: Field Visits, Team Tasks, Appointments, Households & Family Links
-- ============================================================================

USE `janconnect360`;

-- ----------------------------------------------------------------------------
-- 5. Field Visits & Evidence
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `field_visits` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `assignee_user_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('planned', 'submitted', 'verified', 'returned', 'cancelled') NOT NULL DEFAULT 'planned',
    `visit_on` DATE NOT NULL,
    `case_id` INT UNSIGNED NOT NULL,
    `visit_type` VARCHAR(64) NULL,
    `landmark` VARCHAR(200) NULL,
    `evidence_checklist` VARCHAR(2000) NULL,
    `verification_outcome` VARCHAR(2000) NULL,
    `next_review_on` DATE NULL,
    `observations` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_visits_ws_status_ward` (`workspace_id`, `status`, `ward_id`, `visit_on`),
    KEY `idx_visits_ws_assignee` (`workspace_id`, `assignee_user_id`, `status`),
    KEY `idx_visits_ws_case` (`workspace_id`, `case_id`),
    CONSTRAINT `fk_visits_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_visits_assignee` FOREIGN KEY (`workspace_id`, `assignee_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_visits_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_visits_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Office & Field Task Register
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tasks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `owner_user_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('todo', 'in_progress', 'submitted', 'done', 'returned', 'cancelled') NOT NULL DEFAULT 'todo',
    `due_on` DATE NOT NULL,
    `priority` ENUM('low', 'normal', 'high', 'urgent') NULL DEFAULT 'normal',
    `service_reference` VARCHAR(100) NULL,
    `expected_outcome` VARCHAR(2000) NULL,
    `reviewer_user_id` INT UNSIGNED NULL,
    `task_type_id` INT UNSIGNED NOT NULL,
    `case_id` INT UNSIGNED NULL,
    `project_id` INT UNSIGNED NULL,
    `details_rich` TEXT NOT NULL,
    `review_note` VARCHAR(2000) NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_tasks_ws_status_due` (`workspace_id`, `status`, `due_on`),
    KEY `idx_tasks_ws_owner` (`workspace_id`, `owner_user_id`, `status`),
    CONSTRAINT `fk_tasks_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_tasks_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_tasks_reviewer` FOREIGN KEY (`workspace_id`, `reviewer_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_tasks_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_tasks_type` FOREIGN KEY (`workspace_id`, `task_type_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_tasks_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Appointments & Janata Darbar
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `meeting_type` VARCHAR(80) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('requested', 'confirmed', 'rescheduled', 'attended', 'no_show', 'cancelled') NOT NULL DEFAULT 'requested',
    `resident_id` INT UNSIGNED NULL,
    `preferred_on` DATE NOT NULL,
    `preferred_time` TIME NOT NULL,
    `confirmed_start` DATETIME(3) NULL,
    `confirmed_end` DATETIME(3) NULL,
    `venue_or_url` VARCHAR(500) NULL,
    `duration_min` SMALLINT UNSIGNED NULL,
    `case_id` INT UNSIGNED NULL,
    `accessibility_note` VARCHAR(1000) NULL,
    `coordinator_user_id` INT UNSIGNED NULL,
    `details` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_appt_ws_coord_slot` (`workspace_id`, `coordinator_user_id`, `status`, `confirmed_start`, `confirmed_end`),
    KEY `idx_appt_ws_status_date` (`workspace_id`, `status`, `preferred_on`),
    CONSTRAINT `fk_appt_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_appt_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_appt_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_appt_coordinator` FOREIGN KEY (`workspace_id`, `coordinator_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_appt_case` FOREIGN KEY (`workspace_id`, `case_id`) REFERENCES `cases` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Households, Membership Reviews & Family Connections
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `households` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `household_ref` VARCHAR(40) NOT NULL,
    `label` VARCHAR(160) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `landmark` VARCHAR(200) NULL,
    `verification_status` ENUM('unverified', 'pending', 'verified') NOT NULL DEFAULT 'unverified',
    `office_note` VARCHAR(2000) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_households_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_households_ws_ref` (`workspace_id`, `household_ref`),
    KEY `idx_households_ws_ward` (`workspace_id`, `ward_id`),
    CONSTRAINT `fk_households_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_households_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `household_members` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `household_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `relationship_code` VARCHAR(32) NOT NULL,
    `valid_from` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `valid_to` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_hhm_ws_household` (`workspace_id`, `household_id`, `valid_to`),
    KEY `idx_hhm_ws_resident_active` (`workspace_id`, `resident_id`, `valid_to`),
    CONSTRAINT `fk_hhm_household` FOREIGN KEY (`workspace_id`, `household_id`) REFERENCES `households` (`workspace_id`, `id`),
    CONSTRAINT `fk_hhm_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `household_reviews` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `household_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `proposed_by_user_id` INT UNSIGNED NULL,
    `action` ENUM('add', 'move', 'end', 'change_relationship') NOT NULL,
    `relationship_code` VARCHAR(32) NOT NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `verification_note` VARCHAR(2000) NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    `reviewer_user_id` INT UNSIGNED NULL,
    `review_note` VARCHAR(2000) NULL,
    `reviewed_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_hhr_ws_status` (`workspace_id`, `status`, `created_at`),
    CONSTRAINT `fk_hhr_household` FOREIGN KEY (`workspace_id`, `household_id`) REFERENCES `households` (`workspace_id`, `id`),
    CONSTRAINT `fk_hhr_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_hhr_reviewer` FOREIGN KEY (`workspace_id`, `reviewer_user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_connections` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `household_id` INT UNSIGNED NOT NULL,
    `first_resident_id` INT UNSIGNED NOT NULL,
    `second_resident_id` INT UNSIGNED NOT NULL,
    `relationship_code` VARCHAR(32) NOT NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `verification_note` VARCHAR(2000) NOT NULL,
    `status` ENUM('verified', 'revoked') NOT NULL DEFAULT 'verified',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_fc_ws_household` (`workspace_id`, `household_id`),
    CONSTRAINT `fk_fc_household` FOREIGN KEY (`workspace_id`, `household_id`) REFERENCES `households` (`workspace_id`, `id`),
    CONSTRAINT `fk_fc_first_res` FOREIGN KEY (`workspace_id`, `first_resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_fc_second_res` FOREIGN KEY (`workspace_id`, `second_resident_id`) REFERENCES `residents` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

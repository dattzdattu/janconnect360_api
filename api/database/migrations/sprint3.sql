-- ============================================================================
-- InfiJanConnect360 — Sprint 3 Migration (MySQL / MariaDB)
-- Modules: Welfare Schemes & Assistance, Blood Donors & Requests,
--          Jobs, Job Applications, Work & Business Profiles
-- ============================================================================

USE `janconnect360`;

-- ----------------------------------------------------------------------------
-- 9. Welfare Schemes & Individual Screening
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `schemes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `service_category` VARCHAR(80) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `status` ENUM('draft', 'active', 'expired', 'archived') NOT NULL DEFAULT 'draft',
    `target_on` DATE NOT NULL,
    `eligibility` VARCHAR(4000) NULL,
    `required_documents` VARCHAR(4000) NULL,
    `department_id` INT UNSIGNED NULL,
    `application_link` VARCHAR(500) NULL,
    `deadline_on` DATE NULL,
    `youtube_url` VARCHAR(2048) NULL,
    `details` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schemes_ws_id` (`workspace_id`, `id`),
    KEY `idx_schemes_ws_status` (`workspace_id`, `status`, `ward_id`),
    CONSTRAINT `fk_schemes_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_schemes_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_schemes_dept` FOREIGN KEY (`workspace_id`, `department_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scheme_cases` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `scheme_id` INT UNSIGNED NOT NULL,
    `status` ENUM(
        'screening',
        'documents_pending',
        'eligible',
        'ineligible',
        'submitted',
        'approved',
        'rejected',
        'benefit_received',
        'closed'
    ) NOT NULL DEFAULT 'screening',
    `intake_id` INT UNSIGNED NOT NULL,
    `owner_user_id` INT UNSIGNED NOT NULL,
    `priority` ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    `department_reference` VARCHAR(100) NULL,
    `follow_up_on` DATE NULL,
    `benefit_on` DATE NULL,
    `benefit_amount` DECIMAL(15, 2) NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `documents_checked` TINYINT(1) NOT NULL DEFAULT 0,
    `notes` TEXT NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_sc_ws_status_owner` (`workspace_id`, `status`, `owner_user_id`),
    KEY `idx_sc_ws_resident` (`workspace_id`, `resident_id`),
    CONSTRAINT `fk_sc_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_sc_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_sc_scheme` FOREIGN KEY (`workspace_id`, `scheme_id`) REFERENCES `schemes` (`workspace_id`, `id`),
    CONSTRAINT `fk_sc_intake` FOREIGN KEY (`workspace_id`, `intake_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_sc_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Blood Donation Registry & Coordination Requests
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `donor_registrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `blood_group` VARCHAR(8) NOT NULL,
    `availability` ENUM('available', 'unavailable', 'paused') NOT NULL DEFAULT 'available',
    `contact_channel_id` INT UNSIGNED NOT NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_donor_ws_resident` (`workspace_id`, `resident_id`),
    KEY `idx_donor_ws_group_avail` (`workspace_id`, `blood_group`, `availability`, `ward_id`),
    CONSTRAINT `fk_donor_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_donor_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_donor_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_donor_channel` FOREIGN KEY (`workspace_id`, `contact_channel_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blood_requests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `facility_name` VARCHAR(160) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `requested_group` VARCHAR(8) NOT NULL,
    `needed_on` DATE NOT NULL,
    `status` ENUM('requested', 'coordinating', 'referred', 'fulfilled', 'closed', 'cancelled') NOT NULL DEFAULT 'requested',
    `owner_user_id` INT UNSIGNED NULL,
    `note` VARCHAR(2000) NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_br_ws_status_group` (`workspace_id`, `status`, `requested_group`),
    CONSTRAINT `fk_br_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_br_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_br_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`),
    CONSTRAINT `fk_br_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Local Jobs, Applications & Citizen Work Profiles
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `jobs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `employer` VARCHAR(160) NOT NULL,
    `employment_type_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `deadline_on` DATE NOT NULL,
    `openings` INT UNSIGNED NOT NULL DEFAULT 1,
    `pay_information` VARCHAR(200) NULL,
    `status` ENUM('draft', 'published', 'closed', 'archived') NOT NULL DEFAULT 'draft',
    `description` TEXT NOT NULL,
    `requirements` VARCHAR(4000) NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_jobs_ws_id` (`workspace_id`, `id`),
    KEY `idx_jobs_ws_status_deadline` (`workspace_id`, `status`, `deadline_on`),
    CONSTRAINT `fk_jobs_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_jobs_emp_type` FOREIGN KEY (`workspace_id`, `employment_type_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_jobs_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_applications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `job_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `relevant_skills` VARCHAR(2000) NOT NULL,
    `experience` VARCHAR(2000) NOT NULL,
    `resume_file_id` INT UNSIGNED NULL,
    `note` VARCHAR(2000) NULL,
    `consent_id` INT UNSIGNED NOT NULL,
    `status` ENUM('submitted', 'under_review', 'shortlisted', 'declined', 'selected', 'withdrawn') NOT NULL DEFAULT 'submitted',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_job_app_once` (`workspace_id`, `job_id`, `resident_id`),
    KEY `idx_job_app_status` (`workspace_id`, `job_id`, `status`),
    CONSTRAINT `fk_ja_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_ja_job` FOREIGN KEY (`workspace_id`, `job_id`) REFERENCES `jobs` (`workspace_id`, `id`),
    CONSTRAINT `fk_ja_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `work_profiles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED NOT NULL,
    `work_situation_id` INT UNSIGNED NOT NULL,
    `occupation` VARCHAR(160) NOT NULL,
    `business_or_employer` VARCHAR(160) NULL,
    `industry_id` INT UNSIGNED NULL,
    `experience` VARCHAR(500) NOT NULL,
    `skills_and_services` VARCHAR(4000) NOT NULL,
    `job_interest` TINYINT(1) NOT NULL DEFAULT 0,
    `consent_id` INT UNSIGNED NOT NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_wp_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_wp_ws_resident` (`workspace_id`, `resident_id`),
    CONSTRAINT `fk_wp_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_wp_resident` FOREIGN KEY (`workspace_id`, `resident_id`) REFERENCES `residents` (`workspace_id`, `id`),
    CONSTRAINT `fk_wp_situation` FOREIGN KEY (`workspace_id`, `work_situation_id`) REFERENCES `master_values` (`workspace_id`, `id`),
    CONSTRAINT `fk_wp_industry` FOREIGN KEY (`workspace_id`, `industry_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `work_profile_skills` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `work_profile_id` INT UNSIGNED NOT NULL,
    `skill_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_wps_unique` (`workspace_id`, `work_profile_id`, `skill_id`),
    CONSTRAINT `fk_wps_wp` FOREIGN KEY (`workspace_id`, `work_profile_id`) REFERENCES `work_profiles` (`workspace_id`, `id`),
    CONSTRAINT `fk_wps_skill` FOREIGN KEY (`workspace_id`, `skill_id`) REFERENCES `master_values` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

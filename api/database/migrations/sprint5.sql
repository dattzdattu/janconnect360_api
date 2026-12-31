-- ============================================================================
-- InfiJanConnect360 — Sprint 5 Migration (MySQL / MariaDB)
-- Modules: Files, Correspondence, Team Units, Directory, FAQs,
--          Workspace Setups, Invites, Assistant Drafts, Programme Recaps,
--          Source Connectors, Import Batches/Rows, Report Exports, Webhooks
-- ============================================================================

USE `janconnect360`;

CREATE TABLE IF NOT EXISTS `files` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `uploaded_by_user_id` INT UNSIGNED NULL,
    `object_key` VARCHAR(255) NOT NULL,
    `original_name` VARCHAR(200) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `byte_count` INT UNSIGNED NOT NULL,
    `purpose` VARCHAR(64) NOT NULL,
    `digest` VARCHAR(128) NULL,
    `status` ENUM('pending', 'scanning', 'clean', 'quarantined', 'expired') NOT NULL DEFAULT 'pending',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_files_ws_purpose` (`workspace_id`, `purpose`, `status`),
    CONSTRAINT `fk_files_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `correspondence` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `owner_user_id` INT UNSIGNED NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('draft', 'received', 'dispatched', 'filed', 'archived') NOT NULL DEFAULT 'draft',
    `target_on` DATE NOT NULL,
    `direction` ENUM('inbound', 'outbound', 'internal') NULL,
    `classification` ENUM('general', 'restricted', 'confidential') NULL DEFAULT 'general',
    `dispatch_reference` VARCHAR(100) NULL,
    `correspondent` VARCHAR(160) NULL,
    `details` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_corr_ws_status` (`workspace_id`, `status`),
    CONSTRAINT `fk_corr_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_corr_owner` FOREIGN KEY (`workspace_id`, `owner_user_id`) REFERENCES `users` (`workspace_id`, `id`),
    CONSTRAINT `fk_corr_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_units` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `unit_type` VARCHAR(64) NOT NULL,
    `organisation_level` VARCHAR(64) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `responsible_user_id` INT UNSIGNED NOT NULL,
    `status` ENUM('active', 'inactive', 'draft') NOT NULL DEFAULT 'active',
    `approval_reference` VARCHAR(100) NULL,
    `handoff_notes` VARCHAR(4000) NOT NULL,
    `data_partition` ENUM('civic', 'organisation') NOT NULL DEFAULT 'civic',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_team_ws_part` (`workspace_id`, `data_partition`, `status`),
    CONSTRAINT `fk_team_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_team_user` FOREIGN KEY (`workspace_id`, `responsible_user_id`) REFERENCES `users` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `directory_entries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `entry_type` VARCHAR(64) NOT NULL,
    `ward_id` INT UNSIGNED NOT NULL,
    `status` ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'active',
    `target_on` DATE NOT NULL,
    `asset_ref` VARCHAR(100) NULL,
    `landmark` VARCHAR(200) NULL,
    `custodian` VARCHAR(160) NULL,
    `verified_on` DATE NULL,
    `details` TEXT NOT NULL,
    `file_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_dir_ws_ward` (`workspace_id`, `ward_id`, `status`),
    CONSTRAINT `fk_dir_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_dir_ward` FOREIGN KEY (`workspace_id`, `ward_id`) REFERENCES `wards` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `programme_recaps` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `programme_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `summary` TEXT NOT NULL,
    `youtube_url` VARCHAR(2048) NULL,
    `status` ENUM('draft', 'reviewed', 'published', 'withdrawn') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_recap_prog` FOREIGN KEY (`workspace_id`, `programme_id`) REFERENCES `programmes` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faqs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `category` VARCHAR(64) NOT NULL,
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `question` VARCHAR(240) NOT NULL,
    `answer` TEXT NOT NULL,
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_faqs_ws_id` (`workspace_id`, `id`),
    KEY `idx_faqs_ws_status_loc` (`workspace_id`, `status`, `locale`),
    CONSTRAINT `fk_faqs_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faq_surfaces` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `faq_id` INT UNSIGNED NOT NULL,
    `surface` ENUM('command', 'office', 'field', 'citizen', 'public', 'admin') NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_faq_surface` (`workspace_id`, `faq_id`, `surface`),
    CONSTRAINT `fk_fs_faq` FOREIGN KEY (`workspace_id`, `faq_id`) REFERENCES `faqs` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workspace_setups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `workspace_name` VARCHAR(160) NOT NULL,
    `step` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `draft_revision` JSON NOT NULL,
    `status` ENUM('draft', 'ready', 'provisioned', 'cancelled') NOT NULL DEFAULT 'draft',
    `provisioned_workspace_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_ws_setup_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenant_invites` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `role_code` VARCHAR(40) NOT NULL,
    `ward_id` INT UNSIGNED NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `invite_digest` VARCHAR(128) NOT NULL,
    `status` ENUM('pending', 'accepted', 'revoked', 'expired') NOT NULL DEFAULT 'pending',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_invites_ws_email` (`workspace_id`, `email`, `status`),
    CONSTRAINT `fk_invites_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assistant_drafts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `draft_type` ENUM('daily_service_summary', 'department_followup', 'programme_recap') NOT NULL,
    `locale` VARCHAR(20) NOT NULL DEFAULT 'en',
    `source_references` JSON NOT NULL,
    `body` TEXT NOT NULL,
    `status` ENUM('generated', 'reviewed', 'discarded') NOT NULL DEFAULT 'generated',
    `reviewed_by_user_id` INT UNSIGNED NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_ad_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `source_connectors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `source_type` ENUM('census', 'electoral_roll', 'birth', 'death') NOT NULL,
    `geography_id` INT UNSIGNED NOT NULL,
    `update_mode` ENUM('manual', 'schedule', 'event') NOT NULL DEFAULT 'manual',
    `label` VARCHAR(160) NOT NULL,
    `cadence_or_event` VARCHAR(160) NULL,
    `credential_ref` VARCHAR(200) NULL,
    `enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `mode` ENUM('simulation', 'production') NOT NULL DEFAULT 'simulation',
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sc_conn_ws_id` (`workspace_id`, `id`),
    CONSTRAINT `fk_sc_conn_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_sc_conn_geo` FOREIGN KEY (`workspace_id`, `geography_id`) REFERENCES `geography_nodes` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `import_batches` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `source_type` ENUM('census', 'electoral_roll', 'birth', 'death') NOT NULL,
    `geography_id` INT UNSIGNED NOT NULL,
    `connector_id` INT UNSIGNED NULL,
    `release_reference` VARCHAR(160) NOT NULL,
    `issued_on` DATE NOT NULL,
    `authority_reference` VARCHAR(160) NULL,
    `intent` ENUM('snapshot', 'incremental', 'correction', 'reconciliation') NOT NULL DEFAULT 'snapshot',
    `file_id` INT UNSIGNED NULL,
    `fingerprint` VARCHAR(128) NOT NULL,
    `status` ENUM('staged', 'mapping_required', 'validating', 'in_review', 'approved', 'rejected', 'applying', 'applied', 'failed') NOT NULL DEFAULT 'staged',
    `staged_by_user_id` INT UNSIGNED NULL,
    `reviewer_user_id` INT UNSIGNED NULL,
    `review_note` VARCHAR(4000) NULL,
    `reviewed_at` DATETIME(3) NULL,
    `applied_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ib_ws_id` (`workspace_id`, `id`),
    UNIQUE KEY `uq_ib_fingerprint` (`workspace_id`, `source_type`, `fingerprint`),
    CONSTRAINT `fk_ib_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`),
    CONSTRAINT `fk_ib_geo` FOREIGN KEY (`workspace_id`, `geography_id`) REFERENCES `geography_nodes` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `import_rows` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `batch_id` INT UNSIGNED NOT NULL,
    `row_number` INT UNSIGNED NOT NULL,
    `source_reference` VARCHAR(120) NULL,
    `status` ENUM('valid', 'invalid', 'duplicate', 'conflict', 'skipped', 'applied') NOT NULL DEFAULT 'valid',
    `staging_payload` JSON NOT NULL,
    `error_codes` JSON NOT NULL,
    `resolved_target_ref` VARCHAR(120) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_ir_batch` (`workspace_id`, `batch_id`, `status`),
    CONSTRAINT `fk_ir_batch` FOREIGN KEY (`workspace_id`, `batch_id`) REFERENCES `import_batches` (`workspace_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `report_exports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `workspace_id` INT UNSIGNED NOT NULL,
    `report_code` VARCHAR(64) NOT NULL,
    `requested_by_user_id` INT UNSIGNED NULL,
    `format` ENUM('pdf', 'csv') NOT NULL DEFAULT 'csv',
    `filters` JSON NOT NULL,
    `status` ENUM('queued', 'running', 'ready', 'failed', 'expired') NOT NULL DEFAULT 'queued',
    `file_id` INT UNSIGNED NULL,
    `expires_at` DATETIME(3) NULL,
    `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_re_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `provider_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider` VARCHAR(80) NOT NULL,
    `external_event_id` VARCHAR(180) NOT NULL,
    `event_type` VARCHAR(100) NOT NULL,
    `correlation_ref` VARCHAR(160) NULL,
    `received_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `processing_status` ENUM('received', 'processed', 'rejected') NOT NULL DEFAULT 'received',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pe_provider_event` (`provider`, `external_event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

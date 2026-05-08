-- Migration 004 : Permissions granulaires avec héritage
SET NAMES utf8mb4;
SET foreign_key_checks = 0;

-- Permissions sur les dossiers (héritables)
CREATE TABLE IF NOT EXISTS `folder_permissions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `folder_id`  INT UNSIGNED NOT NULL,
    `subject_type` ENUM('user','group') NOT NULL,
    `subject_id`   INT UNSIGNED NOT NULL,
    `can_read`   TINYINT(1) NOT NULL DEFAULT 0,
    `can_write`  TINYINT(1) NOT NULL DEFAULT 0,
    `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
    `can_manage` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Gérer les permissions',
    `inherited`  TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = copie héritée, 0 = explicite',
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_folder_perm` (`folder_id`, `subject_type`, `subject_id`),
    KEY `idx_subject` (`subject_type`, `subject_id`),
    FOREIGN KEY (`folder_id`)  REFERENCES `folders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions sur les documents (surcharge)
CREATE TABLE IF NOT EXISTS `document_permissions` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id`  INT UNSIGNED NOT NULL,
    `subject_type` ENUM('user','group') NOT NULL,
    `subject_id`   INT UNSIGNED NOT NULL,
    `can_read`     TINYINT(1) NOT NULL DEFAULT 0,
    `can_write`    TINYINT(1) NOT NULL DEFAULT 0,
    `can_delete`   TINYINT(1) NOT NULL DEFAULT 0,
    `can_manage`   TINYINT(1) NOT NULL DEFAULT 0,
    `created_by`   INT UNSIGNED DEFAULT NULL,
    `created_at`   DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_doc_perm` (`document_id`, `subject_type`, `subject_id`),
    KEY `idx_subject` (`subject_type`, `subject_id`),
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`)  REFERENCES `users`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accès global par groupe (fallback si aucune perm spécifique)
CREATE TABLE IF NOT EXISTS `group_permissions` (
    `group_id`   INT UNSIGNED NOT NULL,
    `can_upload` TINYINT(1) NOT NULL DEFAULT 0,
    `can_create_folder` TINYINT(1) NOT NULL DEFAULT 0,
    `can_manage_clients` TINYINT(1) NOT NULL DEFAULT 0,
    `can_view_audit` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`group_id`),
    FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `group_permissions` VALUES
    (1, 1, 1, 1, 1),
    (2, 1, 0, 0, 0),
    (3, 0, 0, 0, 0);

SET foreign_key_checks = 1;

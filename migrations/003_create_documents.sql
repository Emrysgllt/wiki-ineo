-- Migration 003 : Documents et versionnage
SET NAMES utf8mb4;
SET foreign_key_checks = 0;

CREATE TABLE IF NOT EXISTS `documents` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `folder_id`       INT UNSIGNED  DEFAULT NULL,
    `title`           VARCHAR(500) NOT NULL,
    `description`     TEXT          DEFAULT NULL,
    `tags`            JSON          DEFAULT NULL,
    `status`          ENUM('draft','published','archived','deleted') NOT NULL DEFAULT 'published',
    `current_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `views`           INT UNSIGNED NOT NULL DEFAULT 0,
    `downloads`       INT UNSIGNED NOT NULL DEFAULT 0,
    `is_pinned`       TINYINT(1)  NOT NULL DEFAULT 0,
    `expires_at`      DATETIME     DEFAULT NULL COMMENT 'Date de péremption',
    `created_by`      INT UNSIGNED  DEFAULT NULL,
    `updated_by`      INT UNSIGNED  DEFAULT NULL,
    `created_at`      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`      DATETIME     DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_folder_id`  (`folder_id`),
    KEY `idx_status`     (`status`),
    KEY `idx_created_by` (`created_by`),
    KEY `idx_expires`    (`expires_at`),
    FOREIGN KEY (`folder_id`)  REFERENCES `folders`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_versions` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id`  INT UNSIGNED NOT NULL,
    `version`      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `file_hash`    VARCHAR(64)  NOT NULL COMMENT 'SHA-256 du fichier',
    `file_path`    VARCHAR(500) NOT NULL COMMENT 'Chemin relatif dans storage/',
    `filename`     VARCHAR(500) NOT NULL COMMENT 'Nom original',
    `mime_type`    VARCHAR(200) NOT NULL,
    `file_ext`     VARCHAR(20)  NOT NULL,
    `file_size`    BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `changelog`    TEXT          DEFAULT NULL COMMENT 'Note de version',
    `indexed_at`   DATETIME      DEFAULT NULL,
    `index_status` ENUM('pending','indexed','failed') NOT NULL DEFAULT 'pending',
    `metadata`     JSON          DEFAULT NULL COMMENT 'Métadonnées extraites (pages, auteur...)',
    `created_by`   INT UNSIGNED  DEFAULT NULL,
    `created_at`   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_doc_version` (`document_id`, `version`),
    KEY `idx_hash`       (`file_hash`),
    KEY `idx_indexed`    (`index_status`),
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`)  REFERENCES `users`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_index` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` INT UNSIGNED NOT NULL,
    `version_id`  INT UNSIGNED NOT NULL,
    `content`     LONGTEXT      DEFAULT NULL COMMENT 'Contenu extrait pour FTS',
    `indexed_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_version_index` (`version_id`),
    FULLTEXT KEY `ft_content`  (`content`),
    FULLTEXT KEY `ft_doc_full` (`content`),
    KEY `idx_document_id` (`document_id`),
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`version_id`)  REFERENCES `document_versions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_views` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` INT UNSIGNED NOT NULL,
    `user_id`     INT UNSIGNED  DEFAULT NULL,
    `ip_address`  VARCHAR(45)   DEFAULT NULL,
    `viewed_at`   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_document_id` (`document_id`),
    KEY `idx_user_id`     (`user_id`),
    KEY `idx_viewed_at`   (`viewed_at`),
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorites` (
    `user_id`     INT UNSIGNED NOT NULL,
    `document_id` INT UNSIGNED NOT NULL,
    `folder_id`   INT UNSIGNED DEFAULT NULL,
    `created_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `document_id`),
    FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)     ON DELETE CASCADE,
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;

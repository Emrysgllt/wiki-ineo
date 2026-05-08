-- Migration 005 : Fiches clients
SET NAMES utf8mb4;
SET foreign_key_checks = 0;

CREATE TABLE IF NOT EXISTS `clients` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`         VARCHAR(255) NOT NULL,
    `slug`         VARCHAR(300) NOT NULL,
    `code`         VARCHAR(50)   DEFAULT NULL COMMENT 'Code interne client',
    `folder_id`    INT UNSIGNED  DEFAULT NULL COMMENT 'Dossier racine du client',
    `logo`         VARCHAR(500)  DEFAULT NULL,
    `address`      TEXT          DEFAULT NULL,
    `city`         VARCHAR(100)  DEFAULT NULL,
    `postal_code`  VARCHAR(10)   DEFAULT NULL,
    `country`      VARCHAR(100)  DEFAULT 'France',
    `website`      VARCHAR(500)  DEFAULT NULL,
    `contract_ref` VARCHAR(200)  DEFAULT NULL,
    `contract_start` DATE        DEFAULT NULL,
    `contract_end`   DATE        DEFAULT NULL,
    `sla_level`    ENUM('standard','premium','enterprise') DEFAULT 'standard',
    `status`       ENUM('active','inactive','prospect') NOT NULL DEFAULT 'active',
    `notes`        TEXT          DEFAULT NULL,
    `tags`         JSON          DEFAULT NULL,
    `created_by`   INT UNSIGNED  DEFAULT NULL,
    `created_at`   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_client_slug` (`slug`),
    UNIQUE KEY `uq_client_code` (`code`),
    KEY `idx_folder_id` (`folder_id`),
    KEY `idx_status`    (`status`),
    FOREIGN KEY (`folder_id`)  REFERENCES `folders`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_contacts` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id`   INT UNSIGNED NOT NULL,
    `firstname`   VARCHAR(100) NOT NULL,
    `lastname`    VARCHAR(100) NOT NULL,
    `role`        VARCHAR(200)  DEFAULT NULL,
    `email`       VARCHAR(255)  DEFAULT NULL,
    `phone`       VARCHAR(50)   DEFAULT NULL,
    `mobile`      VARCHAR(50)   DEFAULT NULL,
    `is_primary`  TINYINT(1)  NOT NULL DEFAULT 0,
    `is_technical` TINYINT(1) NOT NULL DEFAULT 0,
    `notes`       TEXT          DEFAULT NULL,
    `created_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_client_id` (`client_id`),
    FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_procedures` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id`   INT UNSIGNED NOT NULL,
    `title`       VARCHAR(500) NOT NULL,
    `category`    ENUM('network','server','application','security','backup','monitoring','other') DEFAULT 'other',
    `content`     LONGTEXT     NOT NULL,
    `priority`    TINYINT      NOT NULL DEFAULT 3,
    `updated_by`  INT UNSIGNED  DEFAULT NULL,
    `created_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_client_id` (`client_id`),
    KEY `idx_category`  (`category`),
    FULLTEXT KEY `ft_procedure` (`title`, `content`),
    FOREIGN KEY (`client_id`)  REFERENCES `clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;

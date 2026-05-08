-- Migration 001 : Utilisateurs et groupes
SET NAMES utf8mb4;
SET foreign_key_checks = 0;

CREATE TABLE IF NOT EXISTS `groups` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `description` TEXT,
    `ldap_dn`     VARCHAR(500)  DEFAULT NULL,
    `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_group_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `groups` (`id`, `name`, `description`, `is_system`) VALUES
    (1, 'Administrateurs', 'Accès total au wiki', 1),
    (2, 'Utilisateurs',    'Accès standard',      1),
    (3, 'Lecture seule',   'Consultation uniquement', 1);

CREATE TABLE IF NOT EXISTS `users` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`             VARCHAR(100) NOT NULL,
    `email`                VARCHAR(255) NOT NULL,
    `password_hash`        VARCHAR(255)  DEFAULT NULL COMMENT 'NULL si auth LDAP uniquement',
    `firstname`            VARCHAR(100)  DEFAULT NULL,
    `lastname`             VARCHAR(100)  DEFAULT NULL,
    `display_name`         VARCHAR(200)  DEFAULT NULL,
    `avatar`               VARCHAR(500)  DEFAULT NULL,
    `auth_type`            ENUM('local','ldap') NOT NULL DEFAULT 'local',
    `ldap_dn`              VARCHAR(500)  DEFAULT NULL,
    `role`                 ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer',
    `is_active`            TINYINT(1)   NOT NULL DEFAULT 1,
    `totp_secret`          VARCHAR(64)   DEFAULT NULL,
    `totp_enabled`         TINYINT(1)   NOT NULL DEFAULT 0,
    `totp_recovery_codes`  TEXT          DEFAULT NULL COMMENT 'JSON array des codes backup',
    `last_login`           DATETIME      DEFAULT NULL,
    `last_login_ip`        VARCHAR(45)   DEFAULT NULL,
    `failed_attempts`      TINYINT      NOT NULL DEFAULT 0,
    `locked_until`         DATETIME      DEFAULT NULL,
    `password_changed_at`  DATETIME      DEFAULT NULL,
    `force_password_change` TINYINT(1)  NOT NULL DEFAULT 0,
    `department`           VARCHAR(200)  DEFAULT NULL,
    `job_title`            VARCHAR(200)  DEFAULT NULL,
    `preferences`          JSON          DEFAULT NULL,
    `created_at`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_username` (`username`),
    UNIQUE KEY `uq_email` (`email`),
    KEY `idx_auth_type` (`auth_type`),
    KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_groups` (
    `user_id`  INT UNSIGNED NOT NULL,
    `group_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`user_id`, `group_id`),
    FOREIGN KEY (`user_id`)  REFERENCES `users`(`id`)  ON DELETE CASCADE,
    FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
    `id`         VARCHAR(128) NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `ip_address` VARCHAR(45)  NOT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `payload`    MEDIUMTEXT   NOT NULL,
    `last_active` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_last_active` (`last_active`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;

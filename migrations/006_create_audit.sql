-- Migration 006 : Journal d'audit et notifications
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `audit_log` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED     DEFAULT NULL,
    `username`    VARCHAR(100)     DEFAULT NULL COMMENT 'Cache pour conserver si user supprimé',
    `action`      VARCHAR(100)    NOT NULL,
    `entity_type` VARCHAR(50)      DEFAULT NULL,
    `entity_id`   INT UNSIGNED     DEFAULT NULL,
    `entity_name` VARCHAR(500)     DEFAULT NULL,
    `old_values`  JSON             DEFAULT NULL,
    `new_values`  JSON             DEFAULT NULL,
    `ip_address`  VARCHAR(45)      DEFAULT NULL,
    `user_agent`  VARCHAR(500)     DEFAULT NULL,
    `result`      ENUM('success','failure','warning') NOT NULL DEFAULT 'success',
    `message`     TEXT             DEFAULT NULL,
    `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id`     (`user_id`),
    KEY `idx_action`      (`action`),
    KEY `idx_entity`      (`entity_type`, `entity_id`),
    KEY `idx_created_at`  (`created_at`),
    KEY `idx_result`      (`result`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `type`        VARCHAR(100) NOT NULL,
    `title`       VARCHAR(500) NOT NULL,
    `message`     TEXT          DEFAULT NULL,
    `link`        VARCHAR(500)  DEFAULT NULL,
    `is_read`     TINYINT(1)  NOT NULL DEFAULT 0,
    `created_at`  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at`     DATETIME      DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_id`   (`user_id`),
    KEY `idx_is_read`   (`is_read`),
    KEY `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `indexer_queue` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `version_id`  INT UNSIGNED NOT NULL,
    `priority`    TINYINT     NOT NULL DEFAULT 5,
    `attempts`    TINYINT     NOT NULL DEFAULT 0,
    `status`      ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
    `error`       TEXT         DEFAULT NULL,
    `scheduled_at` DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `processed_at` DATETIME    DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_status`    (`status`),
    KEY `idx_priority`  (`priority`),
    FOREIGN KEY (`version_id`) REFERENCES `document_versions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `config` (
    `key`        VARCHAR(100)  NOT NULL,
    `value`      TEXT           DEFAULT NULL,
    `type`       ENUM('string','integer','boolean','json') NOT NULL DEFAULT 'string',
    `group`      VARCHAR(50)   NOT NULL DEFAULT 'general',
    `updated_by` INT UNSIGNED   DEFAULT NULL,
    `updated_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `config` (`key`, `value`, `type`, `group`) VALUES
    ('ldap_enabled',         '0',        'boolean', 'ldap'),
    ('ldap_host',            '',         'string',  'ldap'),
    ('ldap_port',            '389',      'integer', 'ldap'),
    ('ldap_bind_dn',         '',         'string',  'ldap'),
    ('ldap_bind_pass',       '',         'string',  'ldap'),
    ('ldap_base_dn',         '',         'string',  'ldap'),
    ('smtp_host',            '',         'string',  'smtp'),
    ('smtp_port',            '587',      'integer', 'smtp'),
    ('smtp_user',            '',         'string',  'smtp'),
    ('smtp_pass',            '',         'string',  'smtp'),
    ('smtp_from',            '',         'string',  'smtp'),
    ('docs_obsolete_days',   '365',      'integer', 'general'),
    ('max_upload_size',      '524288000','integer', 'general'),
    ('require_2fa_admin',    '1',        'boolean', 'security'),
    ('require_2fa_all',      '0',        'boolean', 'security'),
    ('session_lifetime',     '7200',     'integer', 'security'),
    ('login_max_attempts',   '5',        'integer', 'security'),
    ('login_lockout_min',    '15',       'integer', 'security');

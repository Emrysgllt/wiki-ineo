-- Migration 002 : Système de dossiers récursif
SET NAMES utf8mb4;
SET foreign_key_checks = 0;

CREATE TABLE IF NOT EXISTS `folders` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id`   INT UNSIGNED  DEFAULT NULL,
    `name`        VARCHAR(255) NOT NULL,
    `slug`        VARCHAR(300) NOT NULL,
    `description` TEXT          DEFAULT NULL,
    `icon`        VARCHAR(50)   DEFAULT 'folder',
    `color`       VARCHAR(7)    DEFAULT '#4A90D9',
    `is_client`   TINYINT(1)   NOT NULL DEFAULT 0,
    `client_id`   INT UNSIGNED  DEFAULT NULL,
    `template_id` INT UNSIGNED  DEFAULT NULL,
    `lft`         INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Nested set left',
    `rgt`         INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Nested set right',
    `depth`       SMALLINT     NOT NULL DEFAULT 0,
    `path`        TEXT          DEFAULT NULL COMMENT 'Cache chemin complet /a/b/c',
    `sort_order`  INT          NOT NULL DEFAULT 0,
    `created_by`  INT UNSIGNED  DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_parent_id`   (`parent_id`),
    KEY `idx_client_id`   (`client_id`),
    KEY `idx_nested_set`  (`lft`, `rgt`),
    KEY `idx_is_client`   (`is_client`),
    FOREIGN KEY (`parent_id`) REFERENCES `folders`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `folder_templates` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(255) NOT NULL,
    `description` TEXT          DEFAULT NULL,
    `structure`   JSON         NOT NULL COMMENT 'Arborescence JSON des sous-dossiers à créer',
    `is_default`  TINYINT(1)   NOT NULL DEFAULT 0,
    `created_by`  INT UNSIGNED  DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_template_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `folder_templates` (`id`, `name`, `description`, `structure`, `is_default`) VALUES
(1, 'Dossier Client Standard', 'Template par défaut pour les dossiers clients', '{
  "children": [
    {"name": "01 - Contrats", "icon": "file-contract", "children": []},
    {"name": "02 - Procédures", "icon": "list-check", "children": [
      {"name": "Procédures réseau", "icon": "network-wired", "children": []},
      {"name": "Procédures serveurs", "icon": "server", "children": []},
      {"name": "Procédures applicatives", "icon": "apps", "children": []}
    ]},
    {"name": "03 - Inventaires", "icon": "clipboard-list", "children": []},
    {"name": "04 - Rapports", "icon": "chart-bar", "children": []},
    {"name": "05 - Contacts", "icon": "address-book", "children": []},
    {"name": "06 - Archives", "icon": "archive", "children": []}
  ]
}', 1);

SET foreign_key_checks = 1;

-- Migration 007 : Compte administrateur par défaut
-- ⚠ CHANGER LE MOT DE PASSE immédiatement après installation !
-- Hash bcrypt de "Admin@INEO2024!" — cost 12
SET NAMES utf8mb4;

INSERT IGNORE INTO `users` (
    `id`, `username`, `email`, `password_hash`, `firstname`, `lastname`,
    `display_name`, `auth_type`, `role`, `is_active`, `password_changed_at`
) VALUES (
    1,
    'admin',
    'admin@ineo.local',
    '$2y$12$S3eHN/qj8BV24fSWtXk3Feox6jhF4f.BOr6FWf/fBRSuPpAKLEoRm',
    'Administrateur',
    'INEO',
    'Administrateur',
    'local',
    'admin',
    1,
    NOW()
);

-- Affecter l'admin au groupe Administrateurs
INSERT IGNORE INTO `user_groups` (`user_id`, `group_id`) VALUES (1, 1);

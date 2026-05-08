<?php

namespace App\Controllers;

use Core\Auth\Authenticator;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $cfg  = require ROOT . '/config/app.php';

        // Documents les plus consultés (30 derniers jours)
        $popular = $this->db->fetchAll(
            "SELECT d.id, d.title, d.updated_at, d.views,
                    dv.file_ext, dv.file_size,
                    f.name AS folder_name,
                    u.display_name AS author
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             LEFT JOIN users u ON u.id = d.created_by
             WHERE d.status = 'published' AND d.deleted_at IS NULL
             ORDER BY d.views DESC
             LIMIT 10"
        );

        // Favoris de l'utilisateur
        $favorites = $this->db->fetchAll(
            "SELECT d.id, d.title, d.updated_at, dv.file_ext, f.name AS folder_name
             FROM favorites fav
             JOIN documents d ON d.id = fav.document_id
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             WHERE fav.user_id = ? AND d.status = 'published' AND d.deleted_at IS NULL
             ORDER BY fav.created_at DESC
             LIMIT 6",
            [$user['id']]
        );

        // Docs récemment modifiés
        $recent = $this->db->fetchAll(
            "SELECT d.id, d.title, d.updated_at, dv.file_ext, f.name AS folder_name,
                    u.display_name AS author
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             LEFT JOIN users u ON u.id = d.updated_by
             WHERE d.status = 'published' AND d.deleted_at IS NULL
             ORDER BY d.updated_at DESC
             LIMIT 8"
        );

        // Widget obsolètes (admin seulement)
        $obsolete = [];
        if ($user['role'] === 'admin') {
            $days = $cfg['docs_obsolete_days'];
            $obsolete = $this->db->fetchAll(
                "SELECT d.id, d.title, d.updated_at, dv.file_ext, f.name AS folder_name,
                        DATEDIFF(NOW(), d.updated_at) AS days_old
                 FROM documents d
                 LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
                 LEFT JOIN folders f ON f.id = d.folder_id
                 WHERE d.status = 'published' AND d.deleted_at IS NULL
                   AND DATEDIFF(NOW(), d.updated_at) > ?
                 ORDER BY d.updated_at ASC
                 LIMIT 10",
                [$days]
            );
        }

        // Statistiques rapides
        $stats = $this->db->fetch(
            "SELECT
                (SELECT COUNT(*) FROM documents WHERE status = 'published' AND deleted_at IS NULL) AS total_docs,
                (SELECT COUNT(*) FROM folders) AS total_folders,
                (SELECT COUNT(*) FROM clients WHERE status = 'active') AS total_clients,
                (SELECT COUNT(*) FROM users WHERE is_active = 1) AS total_users"
        );

        // Notifications non lues
        $notifCount = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0",
            [$user['id']]
        );

        $this->render('dashboard.index', [
            'title'       => 'Tableau de bord — Wiki INEO',
            'popular'     => $popular,
            'favorites'   => $favorites,
            'recent'      => $recent,
            'obsolete'    => $obsolete,
            'stats'       => $stats,
            'notifCount'  => $notifCount['cnt'] ?? 0,
        ]);
    }
}

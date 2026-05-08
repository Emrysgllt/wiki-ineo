<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;
use Core\Auth\PermissionChecker;

class FolderController extends BaseController
{
    public function children(string $id): void
    {
        $user   = Authenticator::user();
        $perms  = new PermissionChecker();
        $folder = $this->db->fetch("SELECT * FROM folders WHERE id = ?", [(int)$id]);

        if (!$folder || !$perms->canReadFolder($folder['id'], $user)) {
            $this->json(['error' => 'Accès refusé'], 403);
        }

        $children = $this->db->fetchAll(
            "SELECT f.id, f.name, f.icon, f.color, f.slug,
                    COUNT(DISTINCT c.id) AS sub_count,
                    COUNT(DISTINCT d.id) AS doc_count
             FROM folders f
             LEFT JOIN folders c ON c.parent_id = f.id
             LEFT JOIN documents d ON d.folder_id = f.id AND d.deleted_at IS NULL
             WHERE f.parent_id = ?
             GROUP BY f.id ORDER BY f.sort_order, f.name",
            [$folder['id']]
        );
        $this->json($children);
    }
}

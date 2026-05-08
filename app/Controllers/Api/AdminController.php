<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;
use App\Services\AuditService;

class AdminController extends BaseController
{
    public function stats(): void
    {
        $this->requireAdmin();
        $stats = $this->db->fetch(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users,
                (SELECT COUNT(*) FROM documents WHERE status = 'published' AND deleted_at IS NULL) AS documents,
                (SELECT COUNT(*) FROM clients WHERE status = 'active') AS clients,
                (SELECT COUNT(*) FROM indexer_queue WHERE status = 'pending') AS pending_index,
                (SELECT SUM(file_size) FROM document_versions dv
                 JOIN documents d ON d.id = dv.document_id WHERE d.deleted_at IS NULL) AS total_size"
        );
        $this->json($stats);
    }

    public function toggleUser(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->db->fetch("SELECT id, is_active, username FROM users WHERE id = ?", [(int)$id]);
        if (!$user) $this->json(['error' => 'Introuvable'], 404);

        $newState = $user['is_active'] ? 0 : 1;
        $this->db->update('users', ['is_active' => $newState], 'id = ?', [$user['id']]);
        AuditService::log($newState ? 'user_enable' : 'user_disable', 'user', $user['id'], $user['username']);
        $this->json(['success' => true, 'is_active' => $newState]);
    }
}

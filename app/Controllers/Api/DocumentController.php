<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;
use Core\Auth\PermissionChecker;

class DocumentController extends BaseController
{
    public function get(string $id): void
    {
        $user = Authenticator::user();
        $doc  = $this->db->fetch(
            "SELECT d.*, dv.file_ext, dv.file_size, dv.mime_type, dv.filename
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             WHERE d.id = ? AND d.deleted_at IS NULL",
            [(int)$id]
        );
        if (!$doc) { $this->json(['error' => 'Introuvable'], 404); }

        $perms = new PermissionChecker();
        if (!$perms->canReadDocument($doc['id'], $user)) {
            $this->json(['error' => 'Accès refusé'], 403);
        }
        $this->json($doc);
    }

    public function trackView(string $id): void
    {
        $user = Authenticator::user();
        $this->db->query("UPDATE documents SET views = views + 1 WHERE id = ?", [(int)$id]);
        $this->db->insert('document_views', [
            'document_id' => (int)$id,
            'user_id'     => $user['id'],
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
        $this->json(['success' => true]);
    }
}

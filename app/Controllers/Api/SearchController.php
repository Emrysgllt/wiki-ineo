<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;

class SearchController extends BaseController
{
    public function search(): void
    {
        $q     = sanitizeInput($this->input('q', ''), 200);
        $limit = min(20, $this->inputInt('limit', 10));
        if (mb_strlen($q) < 2) { $this->json(['results' => []]); }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $docs = $this->db->fetchAll(
            "SELECT d.id, d.title, dv.file_ext, f.name AS folder_name
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             WHERE d.status = 'published' AND d.deleted_at IS NULL
               AND (d.title LIKE ? OR d.description LIKE ?)
             ORDER BY d.views DESC LIMIT ?",
            [$like, $like, $limit]
        );
        $this->json(['results' => $docs]);
    }
}

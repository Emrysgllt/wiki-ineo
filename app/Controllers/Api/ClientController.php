<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class ClientController extends BaseController
{
    public function list(): void
    {
        $q    = sanitizeInput($this->input('q', ''), 100);
        $rows = $this->db->fetchAll(
            "SELECT id, name, code, city, status FROM clients
             WHERE status = 'active' AND (name LIKE ? OR code LIKE ?)
             ORDER BY name LIMIT 20",
            ["%$q%", "%$q%"]
        );
        $this->json($rows);
    }
}

<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use App\Services\AuditService;

class ClientController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();
        $q      = sanitizeInput($this->input('q', ''), 100);
        $status = $this->input('status', 'active');
        $page   = max(1, $this->inputInt('page', 1));
        $limit  = 20;

        $where  = ['1=1'];
        $params = [];

        if ($status && $status !== 'all') {
            $where[]  = 'c.status = ?';
            $params[] = $status;
        }
        if ($q) {
            $like     = "%$q%";
            $where[]  = '(c.name LIKE ? OR c.code LIKE ? OR c.city LIKE ?)';
            $params   = array_merge($params, [$like, $like, $like]);
        }

        $whereStr = implode(' AND ', $where);
        $total    = $this->db->fetch("SELECT COUNT(*) AS n FROM clients c WHERE $whereStr", $params)['n'];
        $pag      = $this->paginate($total, $page, $limit);

        $clients = $this->db->fetchAll(
            "SELECT c.*, f.name AS folder_name,
                    COUNT(DISTINCT doc.id) AS doc_count,
                    COUNT(DISTINCT cc.id) AS contact_count
             FROM clients c
             LEFT JOIN folders f ON f.id = c.folder_id
             LEFT JOIN documents doc ON doc.folder_id = c.folder_id AND doc.deleted_at IS NULL
             LEFT JOIN client_contacts cc ON cc.client_id = c.id
             WHERE $whereStr
             GROUP BY c.id
             ORDER BY c.name
             LIMIT {$limit} OFFSET {$pag['offset']}",
            $params
        );

        $this->render('clients.index', [
            'title'   => 'Clients — Wiki INEO',
            'clients' => $clients,
            'pag'     => $pag,
            'q'       => $q,
            'status'  => $status,
        ]);
    }

    public function show(string $id): void
    {
        $this->requireAuth();
        $client = $this->getClientOrFail((int)$id);

        $contacts = $this->db->fetchAll(
            "SELECT * FROM client_contacts WHERE client_id = ? ORDER BY is_primary DESC, lastname",
            [$client['id']]
        );
        $procedures = $this->db->fetchAll(
            "SELECT cp.*, u.display_name AS author
             FROM client_procedures cp
             LEFT JOIN users u ON u.id = cp.updated_by
             WHERE cp.client_id = ?
             ORDER BY cp.priority ASC, cp.category, cp.title",
            [$client['id']]
        );
        $documents = [];
        if ($client['folder_id']) {
            $documents = $this->db->fetchAll(
                "SELECT d.id, d.title, d.updated_at, dv.file_ext, dv.file_size
                 FROM documents d
                 LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
                 WHERE d.folder_id = ? AND d.deleted_at IS NULL AND d.status = 'published'
                 ORDER BY d.updated_at DESC LIMIT 20",
                [$client['folder_id']]
            );
        }

        $this->render('clients.show', [
            'title'      => $client['name'] . ' — Wiki INEO',
            'client'     => $client,
            'contacts'   => $contacts,
            'procedures' => $procedures,
            'documents'  => $documents,
        ]);
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();

        // Créer le dossier client automatiquement
        $name = sanitizeInput($this->input('name', ''), 255);
        if (!$name) $this->json(['error' => 'Nom requis'], 422);

        $this->db->beginTransaction();
        try {
            // Dossier racine clients si inexistant
            $rootFolder = $this->db->fetch("SELECT id FROM folders WHERE name = 'Clients' AND parent_id IS NULL");
            if (!$rootFolder) {
                $rootFolderId = $this->db->insert('folders', [
                    'name'       => 'Clients',
                    'slug'       => 'clients',
                    'icon'       => 'building',
                    'created_by' => $user['id'],
                ]);
            } else {
                $rootFolderId = $rootFolder['id'];
            }

            // Dossier du client
            $folderId = $this->db->insert('folders', [
                'parent_id'   => $rootFolderId,
                'name'        => $name,
                'slug'        => slugify($name),
                'icon'        => 'building-user',
                'is_client'   => 1,
                'template_id' => 1,
                'created_by'  => $user['id'],
            ]);

            // Appliquer le template standard client
            $this->applyFolderTemplate($folderId, 1, $user['id']);

            $clientId = $this->db->insert('clients', [
                'name'            => $name,
                'slug'            => slugify($name),
                'code'            => sanitizeInput($this->input('code', ''), 50) ?: null,
                'folder_id'       => $folderId,
                'address'         => sanitizeInput($this->input('address', ''), 500),
                'city'            => sanitizeInput($this->input('city', ''), 100),
                'postal_code'     => sanitizeInput($this->input('postal_code', ''), 10),
                'contract_ref'    => sanitizeInput($this->input('contract_ref', ''), 200),
                'contract_start'  => $this->input('contract_start') ?: null,
                'contract_end'    => $this->input('contract_end') ?: null,
                'sla_level'       => $this->input('sla_level', 'standard'),
                'status'          => 'active',
                'created_by'      => $user['id'],
            ]);

            // Lier le folder au client
            $this->db->update('folders', ['client_id' => $clientId], 'id = ?', [$folderId]);

            $this->db->commit();
            AuditService::log('client_create', 'client', $clientId, $name);
            $this->json(['success' => true, 'id' => $clientId, 'redirect' => "/clients/$clientId"]);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $client = $this->getClientOrFail((int)$id);

        $this->db->update('clients', [
            'name'           => sanitizeInput($this->input('name', $client['name']), 255),
            'code'           => sanitizeInput($this->input('code', ''), 50) ?: null,
            'address'        => sanitizeInput($this->input('address', ''), 500),
            'city'           => sanitizeInput($this->input('city', ''), 100),
            'postal_code'    => sanitizeInput($this->input('postal_code', ''), 10),
            'website'        => sanitizeInput($this->input('website', ''), 500),
            'contract_ref'   => sanitizeInput($this->input('contract_ref', ''), 200),
            'contract_start' => $this->input('contract_start') ?: null,
            'contract_end'   => $this->input('contract_end') ?: null,
            'sla_level'      => $this->input('sla_level', $client['sla_level']),
            'status'         => $this->input('status', $client['status']),
            'notes'          => sanitizeInput($this->input('notes', ''), 5000),
        ], 'id = ?', [$client['id']]);

        AuditService::log('client_update', 'client', $client['id'], $client['name']);
        $this->json(['success' => true]);
    }

    public function delete(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $client = $this->getClientOrFail((int)$id);
        $this->db->update('clients', ['status' => 'inactive'], 'id = ?', [$client['id']]);
        AuditService::log('client_delete', 'client', $client['id'], $client['name']);
        $this->json(['success' => true, 'redirect' => '/clients']);
    }

    public function contacts(string $id): void
    {
        $this->requireAuth();
        $client = $this->getClientOrFail((int)$id);
        $rows   = $this->db->fetchAll(
            "SELECT * FROM client_contacts WHERE client_id = ? ORDER BY is_primary DESC, lastname",
            [$client['id']]
        );
        $this->json($rows);
    }

    public function storeContact(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $client = $this->getClientOrFail((int)$id);

        $cid = $this->db->insert('client_contacts', [
            'client_id'    => $client['id'],
            'firstname'    => sanitizeInput($this->input('firstname', ''), 100),
            'lastname'     => sanitizeInput($this->input('lastname', ''), 100),
            'role'         => sanitizeInput($this->input('role', ''), 200),
            'email'        => filter_var($this->input('email', ''), FILTER_SANITIZE_EMAIL) ?: null,
            'phone'        => sanitizeInput($this->input('phone', ''), 50),
            'mobile'       => sanitizeInput($this->input('mobile', ''), 50),
            'is_primary'   => (int)(bool)$this->input('is_primary'),
            'is_technical' => (int)(bool)$this->input('is_technical'),
            'notes'        => sanitizeInput($this->input('notes', ''), 2000),
        ]);
        AuditService::log('client_contact_add', 'client', $client['id'], $client['name']);
        $this->json(['success' => true, 'id' => $cid]);
    }

    public function updateContact(string $id, string $cid): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $client = $this->getClientOrFail((int)$id);
        $this->db->update('client_contacts', [
            'firstname'    => sanitizeInput($this->input('firstname', ''), 100),
            'lastname'     => sanitizeInput($this->input('lastname', ''), 100),
            'role'         => sanitizeInput($this->input('role', ''), 200),
            'email'        => filter_var($this->input('email', ''), FILTER_SANITIZE_EMAIL) ?: null,
            'phone'        => sanitizeInput($this->input('phone', ''), 50),
            'mobile'       => sanitizeInput($this->input('mobile', ''), 50),
            'is_primary'   => (int)(bool)$this->input('is_primary'),
            'is_technical' => (int)(bool)$this->input('is_technical'),
        ], 'id = ? AND client_id = ?', [(int)$cid, $client['id']]);
        $this->json(['success' => true]);
    }

    public function deleteContact(string $id, string $cid): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $client = $this->getClientOrFail((int)$id);
        $this->db->delete('client_contacts', 'id = ? AND client_id = ?', [(int)$cid, $client['id']]);
        $this->json(['success' => true]);
    }

    public function procedures(string $id): void
    {
        $this->requireAuth();
        $client = $this->getClientOrFail((int)$id);
        $rows   = $this->db->fetchAll(
            "SELECT cp.*, u.display_name AS author
             FROM client_procedures cp LEFT JOIN users u ON u.id = cp.updated_by
             WHERE cp.client_id = ? ORDER BY cp.priority, cp.category, cp.title",
            [$client['id']]
        );
        $this->json($rows);
    }

    public function storeProcedure(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $client = $this->getClientOrFail((int)$id);
        $pid    = $this->db->insert('client_procedures', [
            'client_id'  => $client['id'],
            'title'      => sanitizeInput($this->input('title', ''), 500),
            'category'   => $this->input('category', 'other'),
            'content'    => $this->input('content', ''),
            'priority'   => $this->inputInt('priority', 3),
            'updated_by' => $user['id'],
        ]);
        $this->json(['success' => true, 'id' => $pid]);
    }

    public function updateProcedure(string $id, string $pid): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $client = $this->getClientOrFail((int)$id);
        $this->db->update('client_procedures', [
            'title'      => sanitizeInput($this->input('title', ''), 500),
            'category'   => $this->input('category', 'other'),
            'content'    => $this->input('content', ''),
            'priority'   => $this->inputInt('priority', 3),
            'updated_by' => $user['id'],
        ], 'id = ? AND client_id = ?', [(int)$pid, $client['id']]);
        $this->json(['success' => true]);
    }

    private function applyFolderTemplate(int $folderId, int $templateId, int $userId): void
    {
        $tpl = $this->db->fetch("SELECT structure FROM folder_templates WHERE id = ?", [$templateId]);
        if (!$tpl) return;
        $structure = json_decode($tpl['structure'], true);
        $this->createTemplateChildren($folderId, $structure['children'] ?? [], $userId);
    }

    private function createTemplateChildren(int $parentId, array $items, int $userId): void
    {
        foreach ($items as $item) {
            $id = $this->db->insert('folders', [
                'parent_id'  => $parentId,
                'name'       => $item['name'],
                'slug'       => slugify($item['name']),
                'icon'       => $item['icon'] ?? 'folder',
                'created_by' => $userId,
            ]);
            if (!empty($item['children'])) {
                $this->createTemplateChildren($id, $item['children'], $userId);
            }
        }
    }

    private function getClientOrFail(int $id): array
    {
        $c = $this->db->fetch("SELECT * FROM clients WHERE id = ?", [$id]);
        if (!$c) { (new ErrorController())->notFound(); exit; }
        return $c;
    }
}

<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use Core\Auth\PermissionChecker;
use App\Services\AuditService;

class FolderController extends BaseController
{
    private PermissionChecker $perms;

    public function __construct()
    {
        parent::__construct();
        $this->perms = new PermissionChecker();
    }

    public function index(): void
    {
        $this->requireAuth();
        $user = Authenticator::user();

        $roots = $this->db->fetchAll(
            "SELECT f.*, COUNT(c.id) AS child_count,
                    COUNT(d.id) AS doc_count
             FROM folders f
             LEFT JOIN folders c ON c.parent_id = f.id
             LEFT JOIN documents d ON d.folder_id = f.id AND d.deleted_at IS NULL
             WHERE f.parent_id IS NULL
             GROUP BY f.id
             ORDER BY f.sort_order, f.name"
        );

        $this->render('folders.index', [
            'title'   => 'Dossiers — Wiki INEO',
            'folders' => $roots,
        ]);
    }

    public function show(string $id): void
    {
        $this->requireAuth();
        $user   = Authenticator::user();
        $folder = $this->getFolderOrFail((int)$id);

        if (!$this->perms->canReadFolder($folder['id'], $user)) {
            (new ErrorController())->forbidden();
        }

        $children = $this->db->fetchAll(
            "SELECT f.*, COUNT(c.id) AS child_count, COUNT(d.id) AS doc_count
             FROM folders f
             LEFT JOIN folders c ON c.parent_id = f.id
             LEFT JOIN documents d ON d.folder_id = f.id AND d.deleted_at IS NULL
             WHERE f.parent_id = ?
             GROUP BY f.id
             ORDER BY f.sort_order, f.name",
            [$folder['id']]
        );

        $documents = $this->db->fetchAll(
            "SELECT d.id, d.title, d.description, d.views, d.updated_at, d.is_pinned,
                    dv.file_ext, dv.file_size, dv.mime_type,
                    u.display_name AS author
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN users u ON u.id = d.updated_by
             WHERE d.folder_id = ? AND d.status = 'published' AND d.deleted_at IS NULL
             ORDER BY d.is_pinned DESC, d.updated_at DESC",
            [$folder['id']]
        );

        $breadcrumb = $this->buildBreadcrumb($folder['id']);
        $client     = $folder['client_id'] ? $this->db->fetch("SELECT * FROM clients WHERE id = ?", [$folder['client_id']]) : null;

        $this->render('folders.show', [
            'title'      => $folder['name'] . ' — Wiki INEO',
            'folder'     => $folder,
            'children'   => $children,
            'documents'  => $documents,
            'breadcrumb' => $breadcrumb,
            'client'     => $client,
            'canWrite'   => $this->perms->canWriteFolder($folder['id'], $user),
            'canDelete'  => $this->perms->canDeleteFolder($folder['id'], $user),
            'canManage'  => $this->perms->canManageFolder($folder['id'], $user),
        ]);
    }

    public function tree(string $id): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $folder = $this->getFolderOrFail((int)$id);

        if (!$this->perms->canReadFolder($folder['id'], $user)) {
            $this->json(['error' => 'Accès refusé'], 403);
        }

        $this->json($this->buildTree($folder['id']));
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user     = Authenticator::user();
        $parentId = $this->inputInt('parent_id') ?: null;

        if ($parentId && !$this->perms->canWriteFolder($parentId, $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        } elseif (!$parentId && $user['role'] !== 'admin') {
            $this->json(['error' => 'Seuls les admins peuvent créer des dossiers racines'], 403);
        }

        $name       = sanitizeInput($this->input('name', ''), 255);
        $templateId = $this->inputInt('template_id') ?: null;

        if (!$name) $this->json(['error' => 'Nom requis'], 422);

        $this->db->beginTransaction();
        try {
            $folderId = $this->db->insert('folders', [
                'parent_id'   => $parentId,
                'name'        => $name,
                'slug'        => slugify($name),
                'description' => sanitizeInput($this->input('description', ''), 1000),
                'icon'        => sanitizeInput($this->input('icon', 'folder'), 50),
                'color'       => sanitizeInput($this->input('color', '#4A90D9'), 7),
                'is_client'   => (int)(bool)$this->input('is_client'),
                'sort_order'  => $this->inputInt('sort_order'),
                'created_by'  => $user['id'],
            ]);

            $this->updatePath($folderId);

            // Appliquer un template si demandé
            if ($templateId) {
                $this->applyTemplate($folderId, $templateId, $user['id']);
            }

            // Hériter des permissions du parent
            if ($parentId) {
                $this->inheritPermissions($parentId, $folderId);
            }

            $this->db->commit();
            AuditService::log('folder_create', 'folder', $folderId, $name);
            $this->json(['success' => true, 'id' => $folderId, 'redirect' => "/folders/$folderId"]);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $folder = $this->getFolderOrFail((int)$id);

        if (!$this->perms->canWriteFolder($folder['id'], $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        $this->db->update('folders', [
            'name'        => sanitizeInput($this->input('name', $folder['name']), 255),
            'description' => sanitizeInput($this->input('description', ''), 1000),
            'icon'        => sanitizeInput($this->input('icon', $folder['icon']), 50),
            'color'       => sanitizeInput($this->input('color', $folder['color']), 7),
        ], 'id = ?', [$folder['id']]);

        $this->updatePath($folder['id']);
        AuditService::log('folder_update', 'folder', $folder['id'], $folder['name']);
        $this->json(['success' => true]);
    }

    public function delete(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $folder = $this->getFolderOrFail((int)$id);

        if (!$this->perms->canDeleteFolder($folder['id'], $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        // Vérifier que le dossier est vide
        $childCount = $this->db->fetch("SELECT COUNT(*) AS n FROM folders WHERE parent_id = ?", [$folder['id']]);
        $docCount   = $this->db->fetch("SELECT COUNT(*) AS n FROM documents WHERE folder_id = ? AND deleted_at IS NULL", [$folder['id']]);

        if ($childCount['n'] > 0 || $docCount['n'] > 0) {
            $this->json(['error' => 'Le dossier n\'est pas vide'], 422);
        }

        $this->db->delete('folders', 'id = ?', [$folder['id']]);
        AuditService::log('folder_delete', 'folder', $folder['id'], $folder['name']);
        $this->json(['success' => true, 'redirect' => $folder['parent_id'] ? "/folders/{$folder['parent_id']}" : '/folders']);
    }

    public function permissions(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $folder = $this->getFolderOrFail((int)$id);

        if (!$this->perms->canManageFolder($folder['id'], $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        $subjectType = $this->input('subject_type');
        $subjectId   = $this->inputInt('subject_id');
        $perms       = [
            'can_read'   => (int)(bool)$this->input('can_read'),
            'can_write'  => (int)(bool)$this->input('can_write'),
            'can_delete' => (int)(bool)$this->input('can_delete'),
            'can_manage' => (int)(bool)$this->input('can_manage'),
        ];

        if (!in_array($subjectType, ['user', 'group'])) {
            $this->json(['error' => 'Type invalide'], 422);
        }

        $existing = $this->db->fetch(
            "SELECT id FROM folder_permissions WHERE folder_id = ? AND subject_type = ? AND subject_id = ?",
            [$folder['id'], $subjectType, $subjectId]
        );

        if ($existing) {
            $this->db->update('folder_permissions', $perms, 'id = ?', [$existing['id']]);
        } else {
            $this->db->insert('folder_permissions', array_merge($perms, [
                'folder_id'    => $folder['id'],
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'created_by'   => $user['id'],
            ]));
        }

        // Propager aux sous-dossiers si demandé
        if ($this->input('propagate')) {
            $this->propagatePermissions($folder['id'], $subjectType, $subjectId, $perms, $user['id']);
        }

        PermissionChecker::clearCache();
        AuditService::log('folder_permission_update', 'folder', $folder['id'], $folder['name']);
        $this->json(['success' => true]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function buildBreadcrumb(int $folderId): array
    {
        $crumbs = [];
        $id     = $folderId;
        $depth  = 0;
        while ($id && $depth++ < 20) {
            $f = $this->db->fetch("SELECT id, name, parent_id FROM folders WHERE id = ?", [$id]);
            if (!$f) break;
            array_unshift($crumbs, $f);
            $id = $f['parent_id'];
        }
        return $crumbs;
    }

    private function buildTree(int $folderId): array
    {
        $children = $this->db->fetchAll(
            "SELECT f.id, f.name, f.icon, f.color,
                    COUNT(DISTINCT c.id) AS has_children
             FROM folders f
             LEFT JOIN folders c ON c.parent_id = f.id
             WHERE f.parent_id = ?
             GROUP BY f.id ORDER BY f.sort_order, f.name",
            [$folderId]
        );
        foreach ($children as &$c) {
            if ($c['has_children']) {
                $c['children'] = $this->buildTree($c['id']);
            }
        }
        return $children;
    }

    private function updatePath(int $folderId): void
    {
        $breadcrumb = $this->buildBreadcrumb($folderId);
        $path = '/' . implode('/', array_column($breadcrumb, 'name'));
        $depth = count($breadcrumb) - 1;
        $this->db->update('folders', ['path' => $path, 'depth' => $depth], 'id = ?', [$folderId]);
    }

    private function applyTemplate(int $folderId, int $templateId, int $userId): void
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
            $this->updatePath($id);
            if (!empty($item['children'])) {
                $this->createTemplateChildren($id, $item['children'], $userId);
            }
        }
    }

    private function inheritPermissions(int $parentId, int $childId): void
    {
        $perms = $this->db->fetchAll(
            "SELECT * FROM folder_permissions WHERE folder_id = ? AND inherited = 0",
            [$parentId]
        );
        foreach ($perms as $p) {
            try {
                $this->db->insert('folder_permissions', [
                    'folder_id'    => $childId,
                    'subject_type' => $p['subject_type'],
                    'subject_id'   => $p['subject_id'],
                    'can_read'     => $p['can_read'],
                    'can_write'    => $p['can_write'],
                    'can_delete'   => $p['can_delete'],
                    'can_manage'   => $p['can_manage'],
                    'inherited'    => 1,
                    'created_by'   => $p['created_by'],
                ]);
            } catch (\Throwable) {}
        }
    }

    private function propagatePermissions(int $folderId, string $type, int $subjectId, array $perms, int $byUser): void
    {
        $children = $this->db->fetchAll("SELECT id FROM folders WHERE parent_id = ?", [$folderId]);
        foreach ($children as $child) {
            $existing = $this->db->fetch(
                "SELECT id FROM folder_permissions WHERE folder_id = ? AND subject_type = ? AND subject_id = ?",
                [$child['id'], $type, $subjectId]
            );
            if ($existing) {
                $this->db->update('folder_permissions', $perms, 'id = ?', [$existing['id']]);
            } else {
                $this->db->insert('folder_permissions', array_merge($perms, [
                    'folder_id'    => $child['id'],
                    'subject_type' => $type,
                    'subject_id'   => $subjectId,
                    'inherited'    => 1,
                    'created_by'   => $byUser,
                ]));
            }
            $this->propagatePermissions($child['id'], $type, $subjectId, $perms, $byUser);
        }
    }

    private function getFolderOrFail(int $id): array
    {
        $folder = $this->db->fetch("SELECT * FROM folders WHERE id = ?", [$id]);
        if (!$folder) { (new ErrorController())->notFound(); exit; }
        return $folder;
    }
}

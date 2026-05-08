<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use Core\Auth\PermissionChecker;
use App\Services\StorageService;
use App\Services\IndexerService;
use App\Services\AuditService;

class DocumentController extends BaseController
{
    private PermissionChecker $perms;
    private StorageService    $storage;

    public function __construct()
    {
        parent::__construct();
        $this->perms   = new PermissionChecker();
        $this->storage = new StorageService();
    }

    public function show(string $id): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canReadDocument($doc['id'], $user)) {
            (new ErrorController())->forbidden();
        }

        // Incrémenter les vues
        $this->db->query(
            "UPDATE documents SET views = views + 1 WHERE id = ?",
            [$doc['id']]
        );
        $this->db->insert('document_views', [
            'document_id' => $doc['id'],
            'user_id'     => $user['id'],
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $versions = $this->db->fetchAll(
            "SELECT dv.*, u.display_name AS author
             FROM document_versions dv
             LEFT JOIN users u ON u.id = dv.created_by
             WHERE dv.document_id = ?
             ORDER BY dv.version DESC",
            [$doc['id']]
        );

        $isFavorite = (bool) $this->db->fetch(
            "SELECT 1 FROM favorites WHERE user_id = ? AND document_id = ?",
            [$user['id'], $doc['id']]
        );

        $currentVersion = $versions[0] ?? null;

        AuditService::log('document_view', 'document', $doc['id'], $doc['title']);

        $this->render('documents.show', [
            'title'          => $doc['title'] . ' — Wiki INEO',
            'doc'            => $doc,
            'versions'       => $versions,
            'currentVersion' => $currentVersion,
            'isFavorite'     => $isFavorite,
            'canWrite'       => $this->perms->canWriteDocument($doc['id'], $user),
            'canDelete'      => $this->perms->canDeleteDocument($doc['id'], $user),
        ]);
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user     = Authenticator::user();
        $folderId = $this->inputInt('folder_id');

        if ($folderId && !$this->perms->canWriteFolder($folderId, $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        if (empty($_FILES['file'])) {
            $this->json(['error' => 'Aucun fichier fourni'], 422);
        }

        try {
            $stored = $this->storage->store($_FILES['file']);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 422);
        }

        $this->db->beginTransaction();
        try {
            $docId = $this->db->insert('documents', [
                'folder_id'   => $folderId ?: null,
                'title'       => sanitizeInput($this->input('title', $stored['filename']), 500),
                'description' => sanitizeInput($this->input('description', ''), 2000),
                'tags'        => $this->input('tags') ? json_encode(explode(',', $this->input('tags'))) : null,
                'status'      => 'published',
                'created_by'  => $user['id'],
                'updated_by'  => $user['id'],
            ]);

            $versionId = $this->db->insert('document_versions', [
                'document_id' => $docId,
                'version'     => 1,
                'file_hash'   => $stored['hash'],
                'file_path'   => $stored['path'],
                'filename'    => $stored['filename'],
                'mime_type'   => $stored['mime'],
                'file_ext'    => $stored['ext'],
                'file_size'   => $stored['size'],
                'changelog'   => 'Version initiale',
                'created_by'  => $user['id'],
            ]);

            $this->db->commit();

            (new IndexerService())->enqueue($versionId);
            AuditService::log('document_create', 'document', $docId, $stored['filename']);

            $this->json(['success' => true, 'id' => $docId, 'redirect' => "/documents/$docId"]);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            $this->storage->delete($stored['path']);
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canWriteDocument($doc['id'], $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        // Nouvelle version si un fichier est fourni
        if (!empty($_FILES['file']['tmp_name'])) {
            try {
                $stored = $this->storage->store($_FILES['file']);
            } catch (\Throwable $e) {
                $this->json(['error' => $e->getMessage()], 422);
            }

            $newVersion = $doc['current_version'] + 1;
            $versionId  = $this->db->insert('document_versions', [
                'document_id' => $doc['id'],
                'version'     => $newVersion,
                'file_hash'   => $stored['hash'],
                'file_path'   => $stored['path'],
                'filename'    => $stored['filename'],
                'mime_type'   => $stored['mime'],
                'file_ext'    => $stored['ext'],
                'file_size'   => $stored['size'],
                'changelog'   => sanitizeInput($this->input('changelog', ''), 500),
                'created_by'  => $user['id'],
            ]);

            $this->db->update('documents', ['current_version' => $newVersion], 'id = ?', [$doc['id']]);
            (new IndexerService())->enqueue($versionId);
        }

        $this->db->update('documents', [
            'title'       => sanitizeInput($this->input('title', $doc['title']), 500),
            'description' => sanitizeInput($this->input('description', ''), 2000),
            'tags'        => $this->input('tags') ? json_encode(explode(',', $this->input('tags'))) : $doc['tags'],
            'updated_by'  => $user['id'],
        ], 'id = ?', [$doc['id']]);

        AuditService::log('document_update', 'document', $doc['id'], $doc['title']);
        $this->json(['success' => true]);
    }

    public function delete(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canDeleteDocument($doc['id'], $user)) {
            $this->json(['error' => 'Permission refusée'], 403);
        }

        $this->db->update('documents', [
            'status'     => 'deleted',
            'deleted_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$doc['id']]);

        AuditService::log('document_delete', 'document', $doc['id'], $doc['title']);
        $this->json(['success' => true, 'redirect' => $doc['folder_id'] ? "/folders/{$doc['folder_id']}" : '/']);
    }

    public function restore(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $doc = $this->db->fetch("SELECT * FROM documents WHERE id = ?", [(int)$id]);
        if (!$doc) $this->json(['error' => 'Document introuvable'], 404);

        $this->db->update('documents', ['status' => 'published', 'deleted_at' => null], 'id = ?', [$doc['id']]);
        AuditService::log('document_restore', 'document', $doc['id'], $doc['title']);
        $this->json(['success' => true]);
    }

    public function download(string $id): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canReadDocument($doc['id'], $user)) {
            http_response_code(403); exit;
        }

        $versionNum = $this->inputInt('version', $doc['current_version']);
        $version = $this->db->fetch(
            "SELECT * FROM document_versions WHERE document_id = ? AND version = ?",
            [$doc['id'], $versionNum]
        );
        if (!$version) { http_response_code(404); exit; }

        $this->db->query("UPDATE documents SET downloads = downloads + 1 WHERE id = ?", [$doc['id']]);
        AuditService::log('document_download', 'document', $doc['id'], $doc['title']);

        $this->storage->stream($version['file_path'], $version['filename'], $version['mime_type']);
    }

    public function preview(string $id): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canReadDocument($doc['id'], $user)) {
            http_response_code(403); exit;
        }

        $version = $this->db->fetch(
            "SELECT * FROM document_versions WHERE document_id = ? AND version = ?",
            [$doc['id'], $doc['current_version']]
        );
        if (!$version) { http_response_code(404); exit; }

        $this->storage->stream($version['file_path'], $version['filename'], $version['mime_type'], true);
    }

    public function versions(string $id): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canReadDocument($doc['id'], $user)) {
            $this->json(['error' => 'Accès refusé'], 403);
        }

        $versions = $this->db->fetchAll(
            "SELECT dv.id, dv.version, dv.filename, dv.file_size, dv.file_ext,
                    dv.changelog, dv.created_at, u.display_name AS author
             FROM document_versions dv
             LEFT JOIN users u ON u.id = dv.created_by
             WHERE dv.document_id = ?
             ORDER BY dv.version DESC",
            [$doc['id']]
        );
        $this->json($versions);
    }

    public function permissions(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();
        $doc  = $this->getDocOrFail((int)$id);

        if (!$this->perms->canWriteDocument($doc['id'], $user)) {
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
            "SELECT id FROM document_permissions WHERE document_id = ? AND subject_type = ? AND subject_id = ?",
            [$doc['id'], $subjectType, $subjectId]
        );

        if ($existing) {
            $this->db->update('document_permissions', $perms, 'id = ?', [$existing['id']]);
        } else {
            $this->db->insert('document_permissions', array_merge($perms, [
                'document_id'  => $doc['id'],
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'created_by'   => $user['id'],
            ]));
        }

        PermissionChecker::clearCache();
        AuditService::log('document_permission_update', 'document', $doc['id'], $doc['title']);
        $this->json(['success' => true]);
    }

    private function getDocOrFail(int $id): array
    {
        $doc = $this->db->fetch(
            "SELECT d.*, dv.file_ext, dv.mime_type, dv.file_size, dv.file_path, dv.filename,
                    f.name AS folder_name, f.id AS folder_id
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             WHERE d.id = ? AND d.deleted_at IS NULL",
            [$id]
        );
        if (!$doc) { (new ErrorController())->notFound(); exit; }
        return $doc;
    }
}

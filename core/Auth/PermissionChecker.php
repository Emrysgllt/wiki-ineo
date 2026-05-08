<?php

namespace Core\Auth;

use Core\Database\Connection;

class PermissionChecker
{
    private static array $cache = [];
    private Connection $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    // ─── Dossiers ────────────────────────────────────────────────────────────

    public function canReadFolder(int $folderId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        return $this->folderPerm($folderId, $user)['can_read'] ?? false;
    }

    public function canWriteFolder(int $folderId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        return $this->folderPerm($folderId, $user)['can_write'] ?? false;
    }

    public function canDeleteFolder(int $folderId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        return $this->folderPerm($folderId, $user)['can_delete'] ?? false;
    }

    public function canManageFolder(int $folderId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        return $this->folderPerm($folderId, $user)['can_manage'] ?? false;
    }

    // ─── Documents ────────────────────────────────────────────────────────────

    public function canReadDocument(int $docId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        $perm = $this->docPerm($docId, $user);
        if ($perm !== null) return (bool) $perm['can_read'];
        $doc = $this->db->fetch("SELECT folder_id FROM documents WHERE id = ?", [$docId]);
        return $doc && $doc['folder_id'] ? $this->canReadFolder($doc['folder_id'], $user) : false;
    }

    public function canWriteDocument(int $docId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        $perm = $this->docPerm($docId, $user);
        if ($perm !== null) return (bool) $perm['can_write'];
        $doc = $this->db->fetch("SELECT folder_id FROM documents WHERE id = ?", [$docId]);
        return $doc && $doc['folder_id'] ? $this->canWriteFolder($doc['folder_id'], $user) : false;
    }

    public function canDeleteDocument(int $docId, array $user): bool
    {
        if ($user['role'] === 'admin') return true;
        $perm = $this->docPerm($docId, $user);
        if ($perm !== null) return (bool) $perm['can_delete'];
        $doc = $this->db->fetch("SELECT folder_id, created_by FROM documents WHERE id = ?", [$docId]);
        if (!$doc) return false;
        if ($doc['created_by'] === $user['id']) return true;
        return $doc['folder_id'] ? $this->canDeleteFolder($doc['folder_id'], $user) : false;
    }

    // ─── Résolution des permissions ──────────────────────────────────────────

    private function folderPerm(int $folderId, array $user): array
    {
        $cacheKey = "folder_{$folderId}_u{$user['id']}";
        if (isset(self::$cache[$cacheKey])) return self::$cache[$cacheKey];

        // Permissions explicites user
        $perm = $this->db->fetch(
            "SELECT * FROM folder_permissions WHERE folder_id = ? AND subject_type = 'user' AND subject_id = ?",
            [$folderId, $user['id']]
        );

        // Permissions groupe (union maximale)
        if (!$perm && !empty($user['group_ids'])) {
            $in   = implode(',', array_fill(0, count($user['group_ids']), '?'));
            $rows = $this->db->fetchAll(
                "SELECT * FROM folder_permissions WHERE folder_id = ? AND subject_type = 'group' AND subject_id IN ($in)",
                array_merge([$folderId], $user['group_ids'])
            );
            if ($rows) {
                $perm = [
                    'can_read'   => max(array_column($rows, 'can_read')),
                    'can_write'  => max(array_column($rows, 'can_write')),
                    'can_delete' => max(array_column($rows, 'can_delete')),
                    'can_manage' => max(array_column($rows, 'can_manage')),
                ];
            }
        }

        // Héritage du parent si aucune perm explicite
        if (!$perm) {
            $folder = $this->db->fetch("SELECT parent_id FROM folders WHERE id = ?", [$folderId]);
            if ($folder && $folder['parent_id']) {
                $perm = $this->folderPerm($folder['parent_id'], $user);
            }
        }

        $result = $perm ?: ['can_read' => false, 'can_write' => false, 'can_delete' => false, 'can_manage' => false];
        self::$cache[$cacheKey] = $result;
        return $result;
    }

    private function docPerm(int $docId, array $user): ?array
    {
        $cacheKey = "doc_{$docId}_u{$user['id']}";
        if (isset(self::$cache[$cacheKey])) return self::$cache[$cacheKey];

        $perm = $this->db->fetch(
            "SELECT * FROM document_permissions WHERE document_id = ? AND subject_type = 'user' AND subject_id = ?",
            [$docId, $user['id']]
        );

        if (!$perm && !empty($user['group_ids'])) {
            $in   = implode(',', array_fill(0, count($user['group_ids']), '?'));
            $rows = $this->db->fetchAll(
                "SELECT * FROM document_permissions WHERE document_id = ? AND subject_type = 'group' AND subject_id IN ($in)",
                array_merge([$docId], $user['group_ids'])
            );
            if ($rows) {
                $perm = [
                    'can_read'   => max(array_column($rows, 'can_read')),
                    'can_write'  => max(array_column($rows, 'can_write')),
                    'can_delete' => max(array_column($rows, 'can_delete')),
                    'can_manage' => max(array_column($rows, 'can_manage')),
                ];
            }
        }

        self::$cache[$cacheKey] = $perm ?: null;
        return $perm ?: null;
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }
}

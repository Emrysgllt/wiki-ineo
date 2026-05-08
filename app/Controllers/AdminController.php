<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use Core\Auth\TOTP;
use App\Services\AuditService;
use App\Services\MailerService;

class AdminController extends BaseController
{
    public function index(): void
    {
        $this->requireAdmin();
        $cfg  = require ROOT . '/config/app.php';
        $days = $cfg['docs_obsolete_days'];

        $stats = $this->db->fetch(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users,
                (SELECT COUNT(*) FROM documents WHERE status = 'published' AND deleted_at IS NULL) AS documents,
                (SELECT COUNT(*) FROM clients WHERE status = 'active') AS clients,
                (SELECT COUNT(*) FROM folders) AS folders,
                (SELECT COUNT(*) FROM documents WHERE status = 'published' AND deleted_at IS NULL
                    AND DATEDIFF(NOW(), updated_at) > $days) AS obsolete,
                (SELECT COUNT(*) FROM indexer_queue WHERE status = 'pending') AS pending_index,
                (SELECT SUM(file_size) FROM document_versions dv
                    JOIN documents d ON d.id = dv.document_id
                    WHERE d.deleted_at IS NULL) AS total_size"
        );

        $recentAudit = $this->db->fetchAll(
            "SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 15"
        );

        $this->render('admin.index', [
            'title'       => 'Administration — Wiki INEO',
            'stats'       => $stats,
            'recentAudit' => $recentAudit,
        ]);
    }

    public function users(): void
    {
        $this->requireAdmin();
        $q    = sanitizeInput($this->input('q', ''), 100);
        $page = max(1, $this->inputInt('page', 1));
        $where = [];
        $params = [];
        if ($q) {
            $like    = "%$q%";
            $where[] = '(u.username LIKE ? OR u.email LIKE ? OR u.display_name LIKE ?)';
            $params  = [$like, $like, $like];
        }
        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total    = $this->db->fetch("SELECT COUNT(*) AS n FROM users u $whereStr", $params)['n'];
        $pag      = $this->paginate($total, $page, 20);

        $users = $this->db->fetchAll(
            "SELECT u.*, GROUP_CONCAT(g.name SEPARATOR ', ') AS group_names
             FROM users u
             LEFT JOIN user_groups ug ON ug.user_id = u.id
             LEFT JOIN groups g ON g.id = ug.group_id
             $whereStr
             GROUP BY u.id
             ORDER BY u.username
             LIMIT 20 OFFSET {$pag['offset']}",
            $params
        );
        $groups = $this->db->fetchAll("SELECT * FROM groups ORDER BY name");

        $this->render('admin.users', [
            'title'  => 'Gestion utilisateurs — Admin',
            'users'  => $users,
            'groups' => $groups,
            'pag'    => $pag,
            'q'      => $q,
        ]);
    }

    public function storeUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $password = $this->input('password', '');
        if (!$password || mb_strlen($password) < 8) {
            $this->json(['error' => 'Mot de passe trop court (min. 8 caractères)'], 422);
        }

        $userId = $this->db->insert('users', [
            'username'      => sanitizeInput($this->input('username', ''), 100),
            'email'         => filter_var($this->input('email', ''), FILTER_SANITIZE_EMAIL),
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'firstname'     => sanitizeInput($this->input('firstname', ''), 100),
            'lastname'      => sanitizeInput($this->input('lastname', ''), 100),
            'display_name'  => sanitizeInput($this->input('display_name', ''), 200),
            'auth_type'     => $this->input('auth_type', 'local'),
            'role'          => $this->input('role', 'viewer'),
            'is_active'     => 1,
            'password_changed_at' => date('Y-m-d H:i:s'),
        ]);

        $groupIds = $_POST['group_ids'] ?? [];
        foreach ($groupIds as $gid) {
            try {
                $this->db->insert('user_groups', ['user_id' => $userId, 'group_id' => (int)$gid]);
            } catch (\Throwable) {}
        }

        AuditService::log('user_create', 'user', $userId, $this->input('username'));
        $this->json(['success' => true, 'id' => $userId]);
    }

    public function updateUser(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [(int)$id]);
        if (!$user) $this->json(['error' => 'Utilisateur introuvable'], 404);

        $updates = [
            'email'        => filter_var($this->input('email', $user['email']), FILTER_SANITIZE_EMAIL),
            'firstname'    => sanitizeInput($this->input('firstname', ''), 100),
            'lastname'     => sanitizeInput($this->input('lastname', ''), 100),
            'display_name' => sanitizeInput($this->input('display_name', ''), 200),
            'role'         => $this->input('role', $user['role']),
            'is_active'    => (int)(bool)$this->input('is_active', 1),
            'department'   => sanitizeInput($this->input('department', ''), 200),
            'job_title'    => sanitizeInput($this->input('job_title', ''), 200),
        ];

        $newPass = $this->input('password', '');
        if ($newPass) {
            if (mb_strlen($newPass) < 8) {
                $this->json(['error' => 'Mot de passe trop court (min. 8)'], 422);
            }
            $updates['password_hash']       = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            $updates['password_changed_at'] = date('Y-m-d H:i:s');
        }

        $this->db->update('users', $updates, 'id = ?', [$user['id']]);

        // Mettre à jour les groupes
        $groupIds = $_POST['group_ids'] ?? [];
        $this->db->delete('user_groups', 'user_id = ?', [$user['id']]);
        foreach ($groupIds as $gid) {
            try {
                $this->db->insert('user_groups', ['user_id' => $user['id'], 'group_id' => (int)$gid]);
            } catch (\Throwable) {}
        }

        AuditService::log('user_update', 'user', $user['id'], $user['username']);
        $this->json(['success' => true]);
    }

    public function deleteUser(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $currentUser = Authenticator::user();
        if ((int)$id === $currentUser['id']) {
            $this->json(['error' => 'Vous ne pouvez pas supprimer votre propre compte'], 422);
        }
        $user = $this->db->fetch("SELECT username FROM users WHERE id = ?", [(int)$id]);
        $this->db->update('users', ['is_active' => 0], 'id = ?', [(int)$id]);
        AuditService::log('user_delete', 'user', (int)$id, $user['username'] ?? '');
        $this->json(['success' => true]);
    }

    public function lockUser(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $minutes  = $this->inputInt('minutes', 60);
        $lockUntil = date('Y-m-d H:i:s', strtotime("+$minutes minutes"));
        $this->db->update('users', ['locked_until' => $lockUntil], 'id = ?', [(int)$id]);
        $this->json(['success' => true]);
    }

    public function groups(): void
    {
        $this->requireAdmin();
        $groups = $this->db->fetchAll(
            "SELECT g.*, COUNT(ug.user_id) AS member_count
             FROM groups g LEFT JOIN user_groups ug ON ug.group_id = g.id
             GROUP BY g.id ORDER BY g.name"
        );
        $this->render('admin.groups', ['title' => 'Groupes — Admin', 'groups' => $groups]);
    }

    public function storeGroup(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = $this->db->insert('groups', [
            'name'        => sanitizeInput($this->input('name', ''), 100),
            'description' => sanitizeInput($this->input('description', ''), 500),
            'ldap_dn'     => $this->input('ldap_dn') ?: null,
        ]);
        $this->db->insert('group_permissions', [
            'group_id'          => $id,
            'can_upload'        => (int)(bool)$this->input('can_upload'),
            'can_create_folder' => (int)(bool)$this->input('can_create_folder'),
            'can_manage_clients'=> (int)(bool)$this->input('can_manage_clients'),
            'can_view_audit'    => (int)(bool)$this->input('can_view_audit'),
        ]);
        $this->json(['success' => true, 'id' => $id]);
    }

    public function updateGroup(string $id): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $this->db->update('groups', [
            'name'        => sanitizeInput($this->input('name', ''), 100),
            'description' => sanitizeInput($this->input('description', ''), 500),
            'ldap_dn'     => $this->input('ldap_dn') ?: null,
        ], 'id = ? AND is_system = 0', [(int)$id]);
        $this->json(['success' => true]);
    }

    public function audit(): void
    {
        $this->requireAdmin();
        $page    = max(1, $this->inputInt('page', 1));
        $action  = $this->input('action', '');
        $result  = $this->input('result', '');
        $userFilter = $this->input('user', '');
        $dateFrom   = $this->input('date_from', '');
        $dateTo     = $this->input('date_to', '');

        $where  = ['1=1'];
        $params = [];

        if ($action)     { $where[] = 'action = ?';          $params[] = $action; }
        if ($result)     { $where[] = 'result = ?';          $params[] = $result; }
        if ($userFilter) { $where[] = 'username LIKE ?';     $params[] = "%$userFilter%"; }
        if ($dateFrom)   { $where[] = 'created_at >= ?';     $params[] = $dateFrom . ' 00:00:00'; }
        if ($dateTo)     { $where[] = 'created_at <= ?';     $params[] = $dateTo . ' 23:59:59'; }

        $ws    = implode(' AND ', $where);
        $total = $this->db->fetch("SELECT COUNT(*) AS n FROM audit_log WHERE $ws", $params)['n'];
        $pag   = $this->paginate($total, $page, 50);

        $logs  = $this->db->fetchAll(
            "SELECT * FROM audit_log WHERE $ws ORDER BY created_at DESC LIMIT 50 OFFSET {$pag['offset']}",
            $params
        );

        $actions = $this->db->fetchAll("SELECT DISTINCT action FROM audit_log ORDER BY action");

        $this->render('admin.audit', [
            'title'   => 'Journal d\'audit — Admin',
            'logs'    => $logs,
            'pag'     => $pag,
            'actions' => array_column($actions, 'action'),
            'filters' => compact('action', 'result', 'userFilter', 'dateFrom', 'dateTo'),
        ]);
    }

    public function obsolete(): void
    {
        $this->requireAdmin();
        $cfg  = require ROOT . '/config/app.php';
        $days = $cfg['docs_obsolete_days'];
        $page = max(1, $this->inputInt('page', 1));

        $total = $this->db->fetch(
            "SELECT COUNT(*) AS n FROM documents
             WHERE status = 'published' AND deleted_at IS NULL AND DATEDIFF(NOW(), updated_at) > ?",
            [$days]
        )['n'];
        $pag = $this->paginate($total, $page, 20);

        $docs = $this->db->fetchAll(
            "SELECT d.id, d.title, d.updated_at, d.views,
                    DATEDIFF(NOW(), d.updated_at) AS days_old,
                    dv.file_ext, f.name AS folder_name, u.display_name AS author
             FROM documents d
             LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
             LEFT JOIN folders f ON f.id = d.folder_id
             LEFT JOIN users u ON u.id = d.updated_by
             WHERE d.status = 'published' AND d.deleted_at IS NULL AND DATEDIFF(NOW(), d.updated_at) > ?
             ORDER BY d.updated_at ASC
             LIMIT 20 OFFSET {$pag['offset']}",
            [$days]
        );

        $this->render('admin.obsolete', [
            'title' => 'Documents obsolètes — Admin',
            'docs'  => $docs,
            'pag'   => $pag,
            'days'  => $days,
        ]);
    }

    public function config(): void
    {
        $this->requireAdmin();
        $configs = $this->db->fetchAll("SELECT * FROM config ORDER BY group, key");
        $grouped = [];
        foreach ($configs as $c) {
            $grouped[$c['group']][] = $c;
        }
        $this->render('admin.config', [
            'title'   => 'Configuration — Admin',
            'configs' => $grouped,
        ]);
    }

    public function saveConfig(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $user = Authenticator::user();

        foreach ($_POST as $key => $value) {
            if ($key === '_csrf') continue;
            $existing = $this->db->fetch("SELECT key, type FROM config WHERE `key` = ?", [$key]);
            if (!$existing) continue;

            $val = match ($existing['type']) {
                'boolean' => (int)(bool)$value,
                'integer' => (int)$value,
                'json'    => json_encode(json_decode($value, true) ?? []),
                default   => sanitizeInput((string)$value, 1000),
            };

            $this->db->update('config', [
                'value'      => $val,
                'updated_by' => $user['id'],
            ], '`key` = ?', [$key]);
        }

        AuditService::log('config_update', 'config');
        $this->flash('success', 'Configuration sauvegardée');
        $this->redirect('/admin/config');
    }
}

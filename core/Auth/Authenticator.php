<?php

namespace Core\Auth;

use Core\Database\Connection;
use Core\Session\SessionManager;
use App\Services\AuditService;

class Authenticator
{
    private Connection $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    // ─── Tentative de connexion ──────────────────────────────────────────────

    public function attempt(string $username, string $password, string $ip): array
    {
        $user = $this->db->fetch(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]
        );

        if (!$user) {
            return ['success' => false, 'error' => 'Identifiants incorrects'];
        }

        // Vérif verrouillage
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success' => false, 'error' => "Compte verrouillé. Réessayez dans $remaining min."];
        }

        $verified = match ($user['auth_type']) {
            'ldap'  => $this->ldapVerify($user['username'], $password, $user),
            default => password_verify($password, $user['password_hash'] ?? ''),
        };

        if (!$verified) {
            $this->incrementFailures($user['id']);
            AuditService::log('login_failed', 'user', $user['id'], $user['username'], [], [], $ip, result: 'failure');
            return ['success' => false, 'error' => 'Identifiants incorrects'];
        }

        // Réinitialiser les échecs
        $this->db->update('users', ['failed_attempts' => 0, 'locked_until' => null], 'id = ?', [$user['id']]);

        // 2FA requis ?
        if ($user['totp_enabled']) {
            SessionManager::set('2fa_pending_user_id', $user['id']);
            SessionManager::set('2fa_pending_ip', $ip);
            return ['success' => true, 'requires_2fa' => true];
        }

        $this->finalizeLogin($user, $ip);
        return ['success' => true, 'requires_2fa' => false, 'user' => $user];
    }

    public function verify2fa(string $code, string $ip): array
    {
        $userId = SessionManager::get('2fa_pending_user_id');
        if (!$userId) return ['success' => false, 'error' => 'Session expirée'];

        $user = $this->db->fetch("SELECT * FROM users WHERE id = ? AND is_active = 1", [$userId]);
        if (!$user) return ['success' => false, 'error' => 'Utilisateur introuvable'];

        $totp = new TOTP($user['totp_secret']);
        if (!$totp->verify(trim($code))) {
            // Tenter les recovery codes
            if (!$this->useRecoveryCode($user, $code)) {
                AuditService::log('2fa_failed', 'user', $user['id'], $user['username'], [], [], $ip, result: 'failure');
                return ['success' => false, 'error' => 'Code incorrect'];
            }
        }

        SessionManager::delete('2fa_pending_user_id');
        SessionManager::delete('2fa_pending_ip');
        $this->finalizeLogin($user, $ip);
        return ['success' => true, 'user' => $user];
    }

    private function finalizeLogin(array $user, string $ip): void
    {
        $this->db->update('users', [
            'last_login'    => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ], 'id = ?', [$user['id']]);

        SessionManager::regenerate();
        SessionManager::set('user_id',    $user['id']);
        SessionManager::set('username',   $user['username']);
        SessionManager::set('user_role',  $user['role']);
        SessionManager::set('auth_time',  time());

        AuditService::log('login_success', 'user', $user['id'], $user['username'], [], [], $ip);
    }

    // ─── LDAP ───────────────────────────────────────────────────────────────

    private function ldapVerify(string $username, string $password, array &$user): bool
    {
        $cfg = require ROOT . '/config/ldap.php';
        if (!$cfg['enabled'] || !extension_loaded('ldap')) return false;

        $ds = @ldap_connect($cfg['host'], $cfg['port']);
        if (!$ds) return false;

        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ds, LDAP_OPT_NETWORK_TIMEOUT, $cfg['timeout']);

        if ($cfg['tls']) @ldap_start_tls($ds);

        // Bind de service pour chercher le DN
        if (!@ldap_bind($ds, $cfg['bind_dn'], $cfg['bind_pass'])) return false;

        $filter  = sprintf($cfg['user_filter'], ldap_escape($username, '', LDAP_ESCAPE_FILTER));
        $results = @ldap_search($ds, $cfg['user_dn'], $filter, array_values($cfg['attributes']));
        if (!$results) return false;

        $entries = ldap_get_entries($ds, $results);
        if ($entries['count'] === 0) return false;

        $userDn = $entries[0]['dn'];

        // Bind avec les credentials de l'utilisateur
        if (!@ldap_bind($ds, $userDn, $password)) {
            ldap_unbind($ds);
            return false;
        }

        // Synchroniser l'utilisateur local depuis LDAP
        $this->syncLdapUser($user, $entries[0], $userDn, $cfg['attributes']);
        ldap_unbind($ds);
        return true;
    }

    private function syncLdapUser(array &$user, array $entry, string $dn, array $attrMap): void
    {
        $updates = [
            'ldap_dn'      => $dn,
            'email'        => $this->ldapAttr($entry, $attrMap['email']) ?? $user['email'],
            'display_name' => $this->ldapAttr($entry, $attrMap['name']) ?? $user['display_name'],
            'firstname'    => $this->ldapAttr($entry, $attrMap['firstname']),
            'lastname'     => $this->ldapAttr($entry, $attrMap['lastname']),
            'department'   => $this->ldapAttr($entry, $attrMap['department']),
            'job_title'    => $this->ldapAttr($entry, $attrMap['title']),
        ];
        $this->db->update('users', array_filter($updates, fn($v) => $v !== null), 'id = ?', [$user['id']]);
        $user = array_merge($user, $updates);
    }

    private function ldapAttr(array $entry, string $attr): ?string
    {
        $attr = strtolower($attr);
        return isset($entry[$attr][0]) ? $entry[$attr][0] : null;
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function incrementFailures(int $userId): void
    {
        $cfg      = require ROOT . '/config/app.php';
        $maxTry   = 5;
        $lockMin  = 15;

        $this->db->query(
            "UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = ?",
            [$userId]
        );
        $user = $this->db->fetch("SELECT failed_attempts FROM users WHERE id = ?", [$userId]);
        if ($user && $user['failed_attempts'] >= $maxTry) {
            $lockUntil = date('Y-m-d H:i:s', strtotime("+$lockMin minutes"));
            $this->db->update('users', ['locked_until' => $lockUntil, 'failed_attempts' => 0], 'id = ?', [$userId]);
        }
    }

    private function useRecoveryCode(array $user, string $code): bool
    {
        $codes = json_decode($user['totp_recovery_codes'] ?? '[]', true);
        $idx   = array_search(strtoupper(trim($code)), array_map('strtoupper', $codes));
        if ($idx === false) return false;
        array_splice($codes, $idx, 1);
        $this->db->update('users', ['totp_recovery_codes' => json_encode($codes)], 'id = ?', [$user['id']]);
        return true;
    }

    public static function user(): ?array
    {
        static $cache = null;
        if ($cache !== null) return $cache;

        $userId = SessionManager::get('user_id');
        if (!$userId) return null;

        $cache = Connection::getInstance()->fetch(
            "SELECT u.*, GROUP_CONCAT(g.id) AS group_ids, GROUP_CONCAT(g.name) AS group_names
             FROM users u
             LEFT JOIN user_groups ug ON ug.user_id = u.id
             LEFT JOIN groups g ON g.id = ug.group_id
             WHERE u.id = ? AND u.is_active = 1
             GROUP BY u.id",
            [$userId]
        ) ?: null;

        if ($cache) {
            $cache['group_ids']   = $cache['group_ids']   ? array_map('intval', explode(',', $cache['group_ids']))   : [];
            $cache['group_names'] = $cache['group_names'] ? explode(',', $cache['group_names']) : [];
        }
        return $cache;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user && $user['role'] === 'admin';
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            AuditService::log('logout', 'user', $user['id'], $user['username']);
        }
        SessionManager::destroy();
    }
}

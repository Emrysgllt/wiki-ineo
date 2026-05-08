<?php

namespace App\Services;

use Core\Database\Connection;
use Core\Auth\Authenticator;

class AuditService
{
    public static function log(
        string  $action,
        string  $entityType = '',
        ?int    $entityId   = null,
        ?string $entityName = null,
        array   $oldValues  = [],
        array   $newValues  = [],
        ?string $ip         = null,
        string  $result     = 'success',
        ?string $message    = null
    ): void {
        try {
            $user = Authenticator::user();
            $db   = Connection::getInstance();
            $db->insert('audit_log', [
                'user_id'     => $user['id'] ?? null,
                'username'    => $user['username'] ?? null,
                'action'      => $action,
                'entity_type' => $entityType ?: null,
                'entity_id'   => $entityId,
                'entity_name' => $entityName,
                'old_values'  => $oldValues ? json_encode($oldValues) : null,
                'new_values'  => $newValues ? json_encode($newValues) : null,
                'ip_address'  => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? null),
                'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                'result'      => $result,
                'message'     => $message,
            ]);
        } catch (\Throwable) {
            // Le journal ne doit jamais faire planter l'application
        }
    }
}

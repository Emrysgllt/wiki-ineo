<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;

class NotificationController extends BaseController
{
    public function index(): void
    {
        $user = Authenticator::user();
        $rows = $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20",
            [$user['id']]
        );
        $unread = $this->db->fetch(
            "SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0",
            [$user['id']]
        );
        $this->json(['notifications' => $rows, 'unread' => (int)$unread['n']]);
    }

    public function markRead(string $id): void
    {
        $user = Authenticator::user();
        $this->db->update('notifications', [
            'is_read' => 1, 'read_at' => date('Y-m-d H:i:s'),
        ], 'id = ? AND user_id = ?', [(int)$id, $user['id']]);
        $this->json(['success' => true]);
    }

    public function readAll(): void
    {
        $user = Authenticator::user();
        $this->db->update('notifications', [
            'is_read' => 1, 'read_at' => date('Y-m-d H:i:s'),
        ], 'user_id = ? AND is_read = 0', [$user['id']]);
        $this->json(['success' => true]);
    }
}

<?php

namespace App\Controllers;

use Core\Auth\Authenticator;

class FavoriteController extends BaseController
{
    public function toggle(string $id): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();
        $docId = (int)$id;

        $exists = $this->db->fetch(
            "SELECT 1 FROM favorites WHERE user_id = ? AND document_id = ?",
            [$user['id'], $docId]
        );

        if ($exists) {
            $this->db->delete('favorites', 'user_id = ? AND document_id = ?', [$user['id'], $docId]);
            $this->json(['success' => true, 'favorited' => false]);
        } else {
            $this->db->insert('favorites', ['user_id' => $user['id'], 'document_id' => $docId]);
            $this->json(['success' => true, 'favorited' => true]);
        }
    }
}

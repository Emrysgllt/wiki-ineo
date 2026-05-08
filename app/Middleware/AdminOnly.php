<?php

namespace App\Middleware;

use Core\Auth\Authenticator;

class AdminOnly
{
    public function handle(): void
    {
        if (!Authenticator::isAdmin()) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Accès réservé aux administrateurs']);
                exit;
            }
            http_response_code(403);
            require APP . '/Views/errors/403.php';
            exit;
        }
    }
}

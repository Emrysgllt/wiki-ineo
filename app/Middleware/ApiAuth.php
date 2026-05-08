<?php

namespace App\Middleware;

use Core\Auth\Authenticator;

class ApiAuth
{
    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        if (!Authenticator::check()) {
            http_response_code(401);
            echo json_encode(['error' => 'Non authentifié']);
            exit;
        }
    }
}

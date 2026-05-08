<?php

namespace App\Middleware;

use Core\Auth\Authenticator;
use Core\Session\SessionManager;

class Auth
{
    public function handle(): void
    {
        if (!Authenticator::check()) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Non authentifié', 'redirect' => '/login']);
                exit;
            }
            $requested = $_SERVER['REQUEST_URI'] ?? '/';
            SessionManager::flash('redirect_after_login', $requested);
            header('Location: /login', true, 302);
            exit;
        }

        // Vérifier expiration de session
        $authTime = SessionManager::get('auth_time', 0);
        $cfg      = require ROOT . '/config/app.php';
        if (time() - $authTime > $cfg['session']['lifetime']) {
            Authenticator::logout();
            header('Location: /login?expired=1', true, 302);
            exit;
        }
    }
}

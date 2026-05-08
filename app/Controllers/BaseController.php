<?php

namespace App\Controllers;

use Core\Session\SessionManager;
use Core\Auth\Authenticator;
use Core\Database\Connection;

abstract class BaseController
{
    protected Connection $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    protected function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $user   = Authenticator::user();
        $config = require ROOT . '/config/app.php';
        $flash  = [
            'success' => SessionManager::getFlash('success'),
            'error'   => SessionManager::getFlash('error'),
            'info'    => SessionManager::getFlash('info'),
        ];
        extract($data);
        $viewPath = APP . '/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vue introuvable : $view");
        }
        ob_start();
        require $viewPath;
        $content = ob_get_clean();
        $layout  = APP . '/Views/layouts/main.php';
        if (file_exists($layout)) {
            require $layout;
        } else {
            echo $content;
        }
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $url, int $status = 302): void
    {
        header("Location: $url", true, $status);
        exit;
    }

    protected function back(): void
    {
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    protected function flash(string $type, string $message): void
    {
        SessionManager::flash($type, $message);
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function inputInt(string $key, int $default = 0): int
    {
        return (int) $this->input($key, $default);
    }

    protected function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!SessionManager::verifyCsrf($token)) {
            $this->json(['error' => 'CSRF token invalide'], 403);
        }
    }

    protected function requireAuth(): void
    {
        if (!Authenticator::check()) {
            if ($this->isAjax()) {
                $this->json(['error' => 'Non authentifié'], 401);
            }
            $this->redirect('/login');
        }
    }

    protected function requireAdmin(): void
    {
        $this->requireAuth();
        if (!Authenticator::isAdmin()) {
            if ($this->isAjax()) {
                $this->json(['error' => 'Accès refusé'], 403);
            }
            (new ErrorController())->forbidden();
        }
    }

    protected function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function paginate(int $total, int $page, int $perPage): array
    {
        $pages   = (int) ceil($total / $perPage);
        $page    = max(1, min($page, max(1, $pages)));
        $offset  = ($page - 1) * $perPage;
        return compact('total', 'page', 'pages', 'perPage', 'offset');
    }
}

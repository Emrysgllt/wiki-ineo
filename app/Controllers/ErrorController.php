<?php

namespace App\Controllers;

class ErrorController extends BaseController
{
    public function notFound(): void
    {
        http_response_code(404);
        $content = '<h2>404 — Page introuvable</h2><p>La ressource demandée n\'existe pas.</p>';
        $layout  = APP . '/Views/errors/404.php';
        if (file_exists($layout)) require $layout;
        else { echo $content; }
        exit;
    }

    public function forbidden(): void
    {
        http_response_code(403);
        $layout = APP . '/Views/errors/403.php';
        if (file_exists($layout)) require $layout;
        else { echo '<h2>403 — Accès refusé</h2>'; }
        exit;
    }

    public function serverError(\Throwable $e): void
    {
        http_response_code(500);
        $debug  = (require ROOT . '/config/app.php')['debug'];
        $layout = APP . '/Views/errors/500.php';
        if (file_exists($layout)) {
            require $layout;
        } else {
            echo $debug ? '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>' : '<h2>500 — Erreur serveur</h2>';
        }
        exit;
    }
}

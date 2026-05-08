<?php
/**
 * Front Controller — seul fichier PHP accessible depuis le web
 */

declare(strict_types=1);

define('ROOT', dirname(__DIR__));

// Démarrer l'output buffering (nécessaire pour les redirections après echo partiel)
ob_start();

require ROOT . '/core/bootstrap.php';

use Core\Session\SessionManager;
use App\Controllers\ErrorController;

// Démarrer la session sécurisée
SessionManager::start();

// En-têtes de sécurité HTTP
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' cdn.jsdelivr.net; font-src cdn.jsdelivr.net; img-src 'self' data: blob:; frame-src 'self';");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Charger les routes et dispatcher
try {
    $router = require ROOT . '/core/Router/routes.php';
    $method = $_SERVER['REQUEST_METHOD'];
    $uri    = $_SERVER['REQUEST_URI'];

    // Méthode spoofée (_method dans les formulaires)
    if ($method === 'POST' && isset($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }

    $router->dispatch($method, $uri);
} catch (\Throwable $e) {
    // Logger l'erreur
    $logFile = STORAGE . '/logs/error.log';
    $msg     = date('[Y-m-d H:i:s] ') . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
    @file_put_contents($logFile, $msg, FILE_APPEND | LOCK_EX);

    ob_end_clean();
    (new ErrorController())->serverError($e);
}

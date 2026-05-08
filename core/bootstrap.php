<?php
/**
 * Point d'entrée du framework — chargé par public/index.php et les scripts CLI
 */

defined('ROOT')    || define('ROOT',    dirname(__DIR__));
defined('APP')     || define('APP',     ROOT . '/app');
defined('STORAGE') || define('STORAGE', ROOT . '/storage');

// Variables d'environnement depuis .env si présent
$envFile = ROOT . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\"'");
        putenv(trim($k) . '=' . trim($v, " \t\n\r\"'"));
    }
}

// Timezone et locale
date_default_timezone_set('Europe/Paris');
setlocale(LC_ALL, 'fr_FR.UTF-8');

// Gestion des erreurs
$config = require ROOT . '/config/app.php';
if ($config['debug']) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

// Autoloader PSR-4 simple
spl_autoload_register(function (string $class): void {
    $map = [
        'Core\\'       => ROOT . '/core/',
        'App\\'        => ROOT . '/app/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $rel  = substr($class, strlen($prefix));
            $path = $base . str_replace('\\', '/', $rel) . '.php';
            if (file_exists($path)) { require_once $path; return; }
        }
    }
});

// Helpers globaux
require ROOT . '/app/Helpers/functions.php';

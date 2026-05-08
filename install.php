#!/usr/bin/env php
<?php
/**
 * Script d'installation Wiki INEO
 * Usage : php install.php
 * Supprimer ce fichier après installation !
 */

define('ROOT', __DIR__);

echo "\n=== Installation Wiki INEO ===\n\n";

// Vérifications préalables
$checks = [
    ['PHP >= 8.2',   PHP_VERSION_ID >= 80200,           PHP_VERSION],
    ['PDO MySQL',    extension_loaded('pdo_mysql'),      ''],
    ['fileinfo',     extension_loaded('fileinfo'),       ''],
    ['json',         extension_loaded('json'),           ''],
    ['zip',          extension_loaded('zip'),            '(recommandé)'],
    ['ldap',         extension_loaded('ldap'),           '(optionnel)'],
];

echo "Vérifications système :\n";
$ok = true;
foreach ($checks as [$label, $pass, $note]) {
    $sym = $pass ? '✓' : '✗';
    echo "  [$sym] $label $note\n";
    if (!$pass && !str_contains($note, 'optionnel') && !str_contains($note, 'recommandé')) {
        $ok = false;
    }
}

if (!$ok) {
    echo "\nImpossible de continuer — vérifiez les prérequis.\n";
    exit(1);
}

// Lire les paramètres
echo "\nConfiguration de la base de données :\n";
$dbHost = readline("  Hôte MySQL [127.0.0.1] : ") ?: '127.0.0.1';
$dbPort = readline("  Port [3306] : ")             ?: '3306';
$dbName = readline("  Nom de la base [wiki_ineo] : ") ?: 'wiki_ineo';
$dbUser = readline("  Utilisateur MySQL : ");
$dbPass = readline("  Mot de passe MySQL : ");

// Tester la connexion
try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=$dbPort;charset=utf8mb4",
        $dbUser, $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "  [✓] Connexion réussie\n";
} catch (PDOException $e) {
    echo "  [✗] Connexion échouée : " . $e->getMessage() . "\n";
    exit(1);
}

// Créer la base si inexistante
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");
echo "  [✓] Base de données : $dbName\n";

// Écrire le .env
$appUrl = readline("\nURL de l'application [https://wiki.ineo.local] : ") ?: 'https://wiki.ineo.local';
$envContent = <<<ENV
APP_ENV=production
APP_DEBUG=false
APP_URL=$appUrl

DB_HOST=$dbHost
DB_PORT=$dbPort
DB_NAME=$dbName
DB_USER=$dbUser
DB_PASS=$dbPass

LDAP_ENABLED=false
SMTP_HOST=
SMTP_PORT=587
SMTP_FROM=wiki@ineo.local
ENV;

file_put_contents(ROOT . '/.env', $envContent);
echo "\n[✓] Fichier .env créé\n";

// Permissions dossiers
$dirs = [
    ROOT . '/storage/documents',
    ROOT . '/storage/temp',
    ROOT . '/storage/logs',
    ROOT . '/storage/thumbnails',
    ROOT . '/storage/exports',
];
foreach ($dirs as $dir) {
    @mkdir($dir, 0750, true);
    echo "[✓] $dir\n";
}

// Exécuter les migrations
echo "\nExécution des migrations SQL...\n";
require ROOT . '/core/bootstrap.php';
$db  = \Core\Database\Connection::getInstance();
$pdo = $db->getPdo();

$pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$files = glob(ROOT . '/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $name = basename($file);
    $exists = $pdo->prepare("SELECT id FROM migrations WHERE filename = ?");
    $exists->execute([$name]);
    if ($exists->fetch()) { echo "  SKIP  $name\n"; continue; }
    try {
        $pdo->exec(file_get_contents($file));
        $pdo->prepare("INSERT INTO migrations (filename) VALUES (?)")->execute([$name]);
        echo "  OK    $name\n";
    } catch (PDOException $e) {
        echo "  ERREUR $name : " . $e->getMessage() . "\n";
    }
}

echo "\n=== Installation terminée ! ===\n";
echo "\nCompte administrateur par défaut :\n";
echo "  Login    : admin\n";
echo "  Password : password\n";
echo "\n⚠ CHANGEZ LE MOT DE PASSE immédiatement dans /admin/users\n";
echo "\nSupprimez ce fichier install.php après utilisation !\n\n";

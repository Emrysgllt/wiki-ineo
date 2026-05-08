#!/usr/bin/env php
<?php
/**
 * Script d'exécution des migrations SQL
 * Usage: php migrations/run_migrations.php
 */

define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

$db = \Core\Database\Connection::getInstance();
$pdo = $db->getPdo();

// Table de suivi des migrations
$pdo->exec("CREATE TABLE IF NOT EXISTS `migrations` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `filename`   VARCHAR(255) NOT NULL,
    `executed_at` DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_filename` (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migrationDir = __DIR__;
$files = glob($migrationDir . '/*.sql');
sort($files);

$executed = 0;
$skipped  = 0;

foreach ($files as $file) {
    $filename = basename($file);
    $stmt = $pdo->prepare("SELECT id FROM migrations WHERE filename = ?");
    $stmt->execute([$filename]);
    if ($stmt->fetch()) {
        echo "  SKIP  $filename\n";
        $skipped++;
        continue;
    }
    $sql = file_get_contents($file);
    try {
        $pdo->exec($sql);
        $pdo->prepare("INSERT INTO migrations (filename) VALUES (?)")->execute([$filename]);
        echo "  OK    $filename\n";
        $executed++;
    } catch (PDOException $e) {
        echo "  ERROR $filename : " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\nMigrations exécutées : $executed, ignorées : $skipped\n";

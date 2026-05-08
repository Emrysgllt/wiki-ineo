#!/usr/bin/env php
<?php
/**
 * Cron : Nettoyage des fichiers temporaires et sessions expirées
 * Crontab : 0 2 * * * php /var/www/wiki/wiki-ineo/cron/cleanup.php >> /var/www/wiki/wiki-ineo/storage/logs/cleanup.log 2>&1
 */

declare(strict_types=1);
define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

use Core\Database\Connection;

$db = Connection::getInstance();

// Supprimer les sessions expirées
$cfg     = require ROOT . '/config/app.php';
$lifetime = $cfg['session']['lifetime'];
$deleted  = $db->delete('sessions', 'last_active < ?', [date('Y-m-d H:i:s', time() - $lifetime)]);
echo "[" . date('Y-m-d H:i:s') . "] Sessions supprimées : $deleted\n";

// Vider les fichiers temporaires > 24h
$tempDir = STORAGE . '/temp';
$count   = 0;
foreach (glob($tempDir . '/*') as $file) {
    if (is_file($file) && (time() - filemtime($file)) > 86400) {
        unlink($file);
        $count++;
    }
}
echo "[" . date('Y-m-d H:i:s') . "] Fichiers temp supprimés : $count\n";

// Supprimer les jobs d'indexation terminés > 7 jours
$db->delete('indexer_queue', "status IN ('done','failed') AND processed_at < ?", [date('Y-m-d H:i:s', strtotime('-7 days'))]);

// Supprimer les logs d'audit > 1 an
$db->delete('audit_log', 'created_at < ?', [date('Y-m-d H:i:s', strtotime('-1 year'))]);

// Supprimer les notifications lues > 30 jours
$db->delete('notifications', 'is_read = 1 AND read_at < ?', [date('Y-m-d H:i:s', strtotime('-30 days'))]);

echo "[" . date('Y-m-d H:i:s') . "] Nettoyage terminé\n";

#!/usr/bin/env php
<?php
/**
 * Cron : Indexation full-text des documents
 * Crontab : * * * * * php /var/www/wiki/wiki-ineo/cron/indexer.php >> /var/www/wiki/wiki-ineo/storage/logs/indexer.log 2>&1
 */

declare(strict_types=1);
define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

use App\Services\IndexerService;

$lock = STORAGE . '/temp/indexer.lock';
if (file_exists($lock) && (time() - filemtime($lock)) < 120) {
    echo "[" . date('Y-m-d H:i:s') . "] Indexeur déjà en cours\n";
    exit(0);
}
file_put_contents($lock, getmypid());

try {
    $indexer = new IndexerService();
    $result  = $indexer->processQueue(30);
    echo "[" . date('Y-m-d H:i:s') . "] Indexation : {$result['processed']} doc(s) traités, {$result['failed']} échec(s)\n";
} finally {
    @unlink($lock);
}

#!/usr/bin/env php
<?php
/**
 * Cron : Rapport hebdomadaire des documents obsolètes par email
 * Crontab : 0 8 * * 1 php /var/www/wiki/wiki-ineo/cron/obsolete_report.php >> /var/www/wiki/wiki-ineo/storage/logs/reports.log 2>&1
 */

declare(strict_types=1);
define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

use Core\Database\Connection;
use App\Services\MailerService;

$db      = Connection::getInstance();
$cfg     = require ROOT . '/config/app.php';
$days    = $cfg['docs_obsolete_days'];

$docs = $db->fetchAll(
    "SELECT d.id, d.title, d.updated_at, DATEDIFF(NOW(), d.updated_at) AS days_old,
            dv.file_ext, f.name AS folder_name, u.display_name AS author, u.email AS author_email
     FROM documents d
     LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
     LEFT JOIN folders f ON f.id = d.folder_id
     LEFT JOIN users u ON u.id = d.updated_by
     WHERE d.status = 'published' AND d.deleted_at IS NULL AND DATEDIFF(NOW(), d.updated_at) > ?
     ORDER BY d.updated_at ASC
     LIMIT 100",
    [$days]
);

if (empty($docs)) {
    echo "[" . date('Y-m-d H:i:s') . "] Aucun document obsolète\n";
    exit(0);
}

// Construire le rapport HTML
$appUrl = $cfg['url'];
$rows   = array_map(fn($d) =>
    "<tr>
        <td><a href='{$appUrl}/documents/{$d['id']}'>" . htmlspecialchars($d['title']) . "</a></td>
        <td>" . htmlspecialchars($d['folder_name'] ?? '—') . "</td>
        <td>" . htmlspecialchars($d['author'] ?? '—') . "</td>
        <td>{$d['days_old']} jours</td>
        <td>" . date('d/m/Y', strtotime($d['updated_at'])) . "</td>
    </tr>",
    $docs
);

$html = "
<!DOCTYPE html><html><body>
<h2>Rapport : Documents obsolètes Wiki INEO</h2>
<p>" . count($docs) . " document(s) n'ont pas été mis à jour depuis plus de {$days} jours.</p>
<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;width:100%'>
<thead><tr><th>Titre</th><th>Dossier</th><th>Auteur</th><th>Ancienneté</th><th>Dernière MAJ</th></tr></thead>
<tbody>" . implode('', $rows) . "</tbody>
</table>
<p><a href='{$appUrl}/admin/obsolete'>Voir dans l'interface admin</a></p>
</body></html>";

// Envoyer aux admins
$admins = $db->fetchAll("SELECT email FROM users WHERE role = 'admin' AND is_active = 1 AND email != ''");
$mailer = new MailerService();
foreach ($admins as $admin) {
    $mailer->send(
        $admin['email'],
        'Wiki INEO — ' . count($docs) . ' document(s) obsolète(s)',
        $html
    );
}

echo "[" . date('Y-m-d H:i:s') . "] Rapport envoyé à " . count($admins) . " admin(s), " . count($docs) . " document(s) obsolète(s)\n";

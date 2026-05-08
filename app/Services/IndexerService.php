<?php

namespace App\Services;

use Core\Database\Connection;

/**
 * Extraction de texte pour l'indexation FULLTEXT
 * Appelé de façon asynchrone via la queue + cron
 */
class IndexerService
{
    private Connection $db;
    private string $storageBase;

    public function __construct()
    {
        $this->db = Connection::getInstance();
        $cfg = require ROOT . '/config/app.php';
        $this->storageBase = $cfg['storage']['documents'];
    }

    public function processQueue(int $limit = 20): array
    {
        $jobs = $this->db->fetchAll(
            "SELECT q.*, dv.file_path, dv.mime_type, dv.document_id
             FROM indexer_queue q
             JOIN document_versions dv ON dv.id = q.version_id
             WHERE q.status = 'pending' AND q.attempts < 3
             ORDER BY q.priority ASC, q.scheduled_at ASC
             LIMIT ?",
            [$limit]
        );

        $results = ['processed' => 0, 'failed' => 0];

        foreach ($jobs as $job) {
            $this->db->update('indexer_queue', [
                'status'   => 'processing',
                'attempts' => $job['attempts'] + 1,
            ], 'id = ?', [$job['id']]);

            try {
                $text = $this->extractText($job['file_path'], $job['mime_type']);
                $this->saveIndex($job['document_id'], $job['version_id'], $text);
                $this->db->update('indexer_queue', [
                    'status'       => 'done',
                    'processed_at' => date('Y-m-d H:i:s'),
                ], 'id = ?', [$job['id']]);
                $this->db->update('document_versions', [
                    'indexed_at'   => date('Y-m-d H:i:s'),
                    'index_status' => 'indexed',
                ], 'id = ?', [$job['version_id']]);
                $results['processed']++;
            } catch (\Throwable $e) {
                $this->db->update('indexer_queue', [
                    'status' => $job['attempts'] >= 2 ? 'failed' : 'pending',
                    'error'  => substr($e->getMessage(), 0, 1000),
                ], 'id = ?', [$job['id']]);
                $this->db->update('document_versions', ['index_status' => 'failed'], 'id = ?', [$job['version_id']]);
                $results['failed']++;
            }
        }

        return $results;
    }

    public function enqueue(int $versionId, int $priority = 5): void
    {
        try {
            $this->db->insert('indexer_queue', [
                'version_id'   => $versionId,
                'priority'     => $priority,
                'status'       => 'pending',
                'scheduled_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {}
    }

    private function extractText(string $relativePath, string $mime): string
    {
        $abs = $this->storageBase . '/' . $relativePath;
        if (!file_exists($abs)) return '';

        return match (true) {
            $mime === 'application/pdf'                                                            => $this->extractPdf($abs),
            in_array($mime, ['application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])       => $this->extractWord($abs, $mime),
            str_starts_with($mime, 'text/')                                                       => $this->extractText_($abs),
            in_array($mime, ['application/xml', 'text/xml', 'image/svg+xml'])                    => $this->extractXml($abs),
            default                                                                               => '',
        };
    }

    private function extractPdf(string $path): string
    {
        // pdftotext (poppler-utils) en priorité, fallback parsing manuel
        if (exec('which pdftotext 2>/dev/null')) {
            $out = [];
            exec('pdftotext -enc UTF-8 ' . escapeshellarg($path) . ' - 2>/dev/null', $out);
            return implode("\n", $out);
        }
        // Parsing basique des chaînes BT/ET dans le PDF
        $content = file_get_contents($path);
        preg_match_all('/BT(.+?)ET/s', $content, $m);
        $text = '';
        foreach ($m[1] as $block) {
            preg_match_all('/\(([^)]+)\)/s', $block, $strings);
            $text .= implode(' ', $strings[1]) . ' ';
        }
        return $text;
    }

    private function extractWord(string $path, string $mime): string
    {
        if ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $zip = new \ZipArchive();
            if ($zip->open($path) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    return strip_tags(str_replace(['</w:p>', '</w:tr>'], "\n", $xml));
                }
            }
        }
        if (exec('which antiword 2>/dev/null')) {
            $out = [];
            exec('antiword ' . escapeshellarg($path) . ' 2>/dev/null', $out);
            return implode("\n", $out);
        }
        return '';
    }

    private function extractText_(string $path): string
    {
        return file_get_contents($path) ?: '';
    }

    private function extractXml(string $path): string
    {
        $content = file_get_contents($path);
        return $content ? strip_tags($content) : '';
    }

    private function saveIndex(int $docId, int $versionId, string $text): void
    {
        $text = mb_substr($this->cleanText($text), 0, 5000000);
        $existing = $this->db->fetch("SELECT id FROM document_index WHERE version_id = ?", [$versionId]);
        if ($existing) {
            $this->db->update('document_index', ['content' => $text], 'version_id = ?', [$versionId]);
        } else {
            $this->db->insert('document_index', [
                'document_id' => $docId,
                'version_id'  => $versionId,
                'content'     => $text,
            ]);
        }
    }

    private function cleanText(string $text): string
    {
        $text = preg_replace('/\s+/', ' ', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s.,;:!?\'"\(\)\-]/u', ' ', $text);
        return trim($text);
    }
}

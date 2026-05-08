<?php

use Core\Router\Router;
use Core\Session\SessionManager;

// ─── Sécurité / HTML ─────────────────────────────────────────────────────────

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): string
{
    return SessionManager::csrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">';
}

// ─── Routing ─────────────────────────────────────────────────────────────────

function url(string $name, array $params = []): string
{
    global $router;
    return $router ? $router->url($name, $params) : '/';
}

function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/');
}

// ─── Flash ───────────────────────────────────────────────────────────────────

function flash_get(string $type): ?string
{
    return SessionManager::getFlash($type);
}

// ─── Formatage ───────────────────────────────────────────────────────────────

function formatFileSize(int $bytes): string
{
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $i = 0;
    while ($bytes >= 1024 && $i < 4) { $bytes /= 1024; $i++; }
    return round($bytes, 1) . ' ' . $units[$i];
}

function formatDate(string|null $date, string $format = 'd/m/Y H:i'): string
{
    if (!$date) return '—';
    return date($format, strtotime($date));
}

function timeAgo(string $date): string
{
    $diff = time() - strtotime($date);
    return match (true) {
        $diff < 60      => 'à l\'instant',
        $diff < 3600    => (int)($diff / 60) . ' min',
        $diff < 86400   => (int)($diff / 3600) . 'h',
        $diff < 604800  => (int)($diff / 86400) . 'j',
        $diff < 2592000 => (int)($diff / 604800) . ' sem.',
        $diff < 31536000 => (int)($diff / 2592000) . ' mois',
        default         => (int)($diff / 31536000) . ' an(s)',
    };
}

function slugify(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[àáâãäå]/u', 'a', $text);
    $text = preg_replace('/[èéêë]/u', 'e', $text);
    $text = preg_replace('/[ìíîï]/u', 'i', $text);
    $text = preg_replace('/[òóôõö]/u', 'o', $text);
    $text = preg_replace('/[ùúûü]/u', 'u', $text);
    $text = preg_replace('/[ç]/u', 'c', $text);
    $text = preg_replace('/[^a-z0-9\s\-_]/u', '', $text);
    $text = preg_replace('/[\s\-]+/', '-', trim($text));
    return substr($text, 0, 200);
}

function iconForExt(string $ext): string
{
    return match (strtolower($ext)) {
        'pdf'                   => 'bi-file-pdf',
        'doc', 'docx'           => 'bi-file-word',
        'xls', 'xlsx'           => 'bi-file-excel',
        'ppt', 'pptx'           => 'bi-file-ppt',
        'mp4', 'webm', 'avi',
        'mov', 'mkv'            => 'bi-camera-video',
        'png', 'jpg', 'jpeg',
        'gif', 'svg', 'webp'    => 'bi-image',
        'zip', 'tar', 'gz',
        'rar', '7z'             => 'bi-file-zip',
        'xml', 'drawio'         => 'bi-diagram-3',
        'txt', 'md'             => 'bi-file-text',
        default                 => 'bi-file-earmark',
    };
}

function colorForExt(string $ext): string
{
    return match (strtolower($ext)) {
        'pdf'               => '#e74c3c',
        'doc', 'docx'       => '#2b579a',
        'xls', 'xlsx'       => '#217346',
        'ppt', 'pptx'       => '#d24726',
        'mp4', 'webm'       => '#9b59b6',
        'png', 'jpg', 'jpeg',
        'gif', 'svg'        => '#f39c12',
        'zip'               => '#7f8c8d',
        default             => '#4a90d9',
    };
}

// ─── Sécurité ────────────────────────────────────────────────────────────────

function sanitizeInput(string $input, int $maxLen = 1000): string
{
    return mb_substr(trim(strip_tags($input)), 0, $maxLen, 'UTF-8');
}

function generateToken(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

// ─── Debug (dev only) ────────────────────────────────────────────────────────

function dd(mixed ...$vars): never
{
    foreach ($vars as $v) {
        echo '<pre>' . e(print_r($v, true)) . '</pre>';
    }
    exit;
}

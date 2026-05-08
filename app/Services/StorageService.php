<?php

namespace App\Services;

class StorageService
{
    private string $base;
    private array  $allowedTypes;

    public function __construct()
    {
        $cfg              = require ROOT . '/config/app.php';
        $this->base       = $cfg['storage']['documents'];
        $this->allowedTypes = $cfg['allowed_types'];
    }

    /**
     * Stocke un fichier uploadé de façon sécurisée hors du DocumentRoot.
     * Le nom sur disque est le hash SHA-256 du contenu → déduplication auto.
     *
     * @return array{hash: string, path: string, filename: string, mime: string, ext: string, size: int}
     */
    public function store(array $uploadedFile): array
    {
        $this->validateUpload($uploadedFile);

        $mime = $this->detectMime($uploadedFile['tmp_name']);
        if (!isset($this->allowedTypes[$mime])) {
            throw new \InvalidArgumentException("Type MIME non autorisé : $mime");
        }

        $ext  = $this->allowedTypes[$mime];
        $hash = hash_file('sha256', $uploadedFile['tmp_name']);
        $dir  = $this->base . '/' . substr($hash, 0, 2) . '/' . substr($hash, 2, 2);

        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $dest = $dir . '/' . $hash . '.' . $ext;
        if (!file_exists($dest)) {
            if (!move_uploaded_file($uploadedFile['tmp_name'], $dest)) {
                throw new \RuntimeException('Impossible de stocker le fichier');
            }
            chmod($dest, 0640);
        }

        return [
            'hash'     => $hash,
            'path'     => $this->relativePath($dest),
            'filename' => $this->sanitizeFilename($uploadedFile['name']),
            'mime'     => $mime,
            'ext'      => $ext,
            'size'     => filesize($dest),
        ];
    }

    public function absolutePath(string $relativePath): string
    {
        return $this->base . '/' . ltrim($relativePath, '/');
    }

    public function relativePath(string $absolute): string
    {
        return ltrim(str_replace($this->base, '', $absolute), '/');
    }

    public function delete(string $relativePath): bool
    {
        $abs = $this->absolutePath($relativePath);
        if (file_exists($abs)) {
            return unlink($abs);
        }
        return false;
    }

    public function readStream(string $relativePath): mixed
    {
        $abs = $this->absolutePath($relativePath);
        if (!file_exists($abs)) return null;
        return fopen($abs, 'rb');
    }

    public function getSize(string $relativePath): int
    {
        $abs = $this->absolutePath($relativePath);
        return file_exists($abs) ? (int) filesize($abs) : 0;
    }

    public function stream(string $relativePath, string $filename, string $mime, bool $inline = false): void
    {
        $abs = $this->absolutePath($relativePath);
        if (!file_exists($abs)) {
            http_response_code(404);
            exit;
        }

        $size = filesize($abs);
        $disposition = $inline ? 'inline' : 'attachment';
        header("Content-Type: $mime");
        header("Content-Disposition: $disposition; filename=\"" . addslashes($filename) . "\"");
        header("Content-Length: $size");
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, no-cache');
        header('X-Content-Type-Options: nosniff');

        // Support Range requests (streaming vidéo)
        if (isset($_SERVER['HTTP_RANGE'])) {
            $this->streamRange($abs, $size, $mime, $filename);
        } else {
            readfile($abs);
        }
        exit;
    }

    private function streamRange(string $path, int $size, string $mime, string $filename): void
    {
        [$unit, $range] = explode('=', $_SERVER['HTTP_RANGE'], 2);
        if ($unit !== 'bytes') { http_response_code(416); exit; }

        [$start, $end] = explode('-', $range);
        $start = (int) $start;
        $end   = $end !== '' ? (int) $end : $size - 1;
        $end   = min($end, $size - 1);

        if ($start > $end) { http_response_code(416); exit; }

        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
        header('Content-Length: ' . ($end - $start + 1));

        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(8192, $remaining));
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($fp);
    }

    private function validateUpload(array $file): void
    {
        if (!isset($file['tmp_name'], $file['name'], $file['size'])) {
            throw new \InvalidArgumentException('Fichier uploadé invalide');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE   => 'Fichier trop grand (ini)',
                UPLOAD_ERR_FORM_SIZE  => 'Fichier trop grand (form)',
                UPLOAD_ERR_PARTIAL    => 'Upload partiel',
                UPLOAD_ERR_NO_FILE    => 'Aucun fichier',
                UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
                UPLOAD_ERR_CANT_WRITE => 'Erreur d\'écriture',
                UPLOAD_ERR_EXTENSION  => 'Extension PHP bloquante',
            ];
            throw new \RuntimeException($errors[$file['error']] ?? 'Erreur upload inconnue');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Fichier non uploadé via HTTP');
        }

        $cfg     = require ROOT . '/config/app.php';
        $maxSize = $cfg['storage']['max_size'];
        if ($file['size'] > $maxSize) {
            throw new \InvalidArgumentException('Fichier trop grand (max ' . formatFileSize($maxSize) . ')');
        }
    }

    private function detectMime(string $tmpPath): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return $finfo->file($tmpPath);
    }

    public function sanitizeFilename(string $name): string
    {
        $name = preg_replace('/[^\p{L}\p{N}\s._\-]/u', '', $name);
        $name = preg_replace('/\s+/', ' ', trim($name));
        return substr($name, 0, 255) ?: 'document';
    }
}

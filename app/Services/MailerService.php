<?php

namespace App\Services;

/**
 * Mailer minimaliste via socket SMTP sans dépendance externe
 */
class MailerService
{
    private array $cfg;

    public function __construct()
    {
        $this->cfg = require ROOT . '/config/smtp.php';
    }

    public function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        if (empty($this->cfg['host'])) return false;

        $textBody ??= strip_tags($htmlBody);
        $boundary   = md5(uniqid('', true));
        $headers    = $this->buildHeaders($boundary);
        $body       = $this->buildBody($htmlBody, $textBody, $boundary);
        $message    = $headers . "\r\n" . $body;

        return $this->sendViaSockets($to, $subject, $message);
    }

    private function buildHeaders(string $boundary): string
    {
        $from = "{$this->cfg['from_name']} <{$this->cfg['from_email']}>";
        return implode("\r\n", [
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"$boundary\"",
            "From: $from",
            "X-Mailer: WikiINEO/1.0",
        ]);
    }

    private function buildBody(string $html, string $text, string $boundary): string
    {
        return "--$boundary\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: quoted-printable\r\n\r\n"
            . quoted_printable_encode($text) . "\r\n"
            . "--$boundary\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: quoted-printable\r\n\r\n"
            . quoted_printable_encode($html) . "\r\n"
            . "--$boundary--";
    }

    private function sendViaSockets(string $to, string $subject, string $message): bool
    {
        $host = $this->cfg['host'];
        $port = $this->cfg['port'];
        $enc  = $this->cfg['encryption'];

        $timeout = $this->cfg['timeout'];
        $errno = $errstr = null;

        $socket = @fsockopen(
            ($enc === 'ssl' ? 'ssl://' : '') . $host,
            $port, $errno, $errstr, $timeout
        );
        if (!$socket) return false;
        stream_set_timeout($socket, $timeout);

        try {
            $this->expect($socket, '220');
            $this->send_($socket, "EHLO " . gethostname());
            $response = $this->expect($socket, '250');

            if ($enc === 'tls') {
                $this->send_($socket, "STARTTLS");
                $this->expect($socket, '220');
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $this->send_($socket, "EHLO " . gethostname());
                $this->expect($socket, '250');
            }

            if ($this->cfg['username']) {
                $this->send_($socket, "AUTH LOGIN");
                $this->expect($socket, '334');
                $this->send_($socket, base64_encode($this->cfg['username']));
                $this->expect($socket, '334');
                $this->send_($socket, base64_encode($this->cfg['password']));
                $this->expect($socket, '235');
            }

            $this->send_($socket, "MAIL FROM:<{$this->cfg['from_email']}>");
            $this->expect($socket, '250');
            $this->send_($socket, "RCPT TO:<$to>");
            $this->expect($socket, '250');
            $this->send_($socket, "DATA");
            $this->expect($socket, '354');
            $this->send_($socket, "Subject: " . mb_encode_mimeheader($subject, 'UTF-8', 'B') . "\r\n" . $message . "\r\n.");
            $this->expect($socket, '250');
            $this->send_($socket, "QUIT");
        } finally {
            fclose($socket);
        }
        return true;
    }

    private function send_(mixed $socket, string $data): void
    {
        fwrite($socket, $data . "\r\n");
    }

    private function expect(mixed $socket, string $code): string
    {
        $response = '';
        while ($line = fgets($socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        if (!str_starts_with(trim($response), $code)) {
            throw new \RuntimeException("SMTP erreur ($code attendu) : " . trim($response));
        }
        return $response;
    }
}

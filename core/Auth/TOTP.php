<?php

namespace Core\Auth;

/**
 * TOTP RFC 6238 — Time-based One-Time Password
 * Implémentation pure PHP sans dépendance
 */
class TOTP
{
    private string $secret;
    private int $digits;
    private int $period;
    private string $algo;

    public function __construct(string $secret, int $digits = 6, int $period = 30, string $algo = 'sha1')
    {
        $this->secret = $secret;
        $this->digits = $digits;
        $this->period = $period;
        $this->algo   = $algo;
    }

    public static function generateSecret(): string
    {
        $bytes  = random_bytes(20);
        $base32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        $buffer = 0;
        $bitsLeft = 0;
        foreach (str_split($bytes) as $byte) {
            $buffer |= ord($byte) << $bitsLeft;
            $bitsLeft += 8;
            while ($bitsLeft >= 5) {
                $secret   .= $base32[$buffer & 31];
                $buffer  >>= 5;
                $bitsLeft -= 5;
            }
        }
        if ($bitsLeft > 0) $secret .= $base32[$buffer & 31];
        return $secret;
    }

    public function verify(string $code, int $window = 1): bool
    {
        $timestamp = (int) floor(time() / $this->period);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->generate($timestamp + $i), $code)) return true;
        }
        return false;
    }

    public function generate(?int $timestamp = null): string
    {
        $timestamp ??= (int) floor(time() / $this->period);
        $secretDecoded = $this->base32Decode($this->secret);
        $time = pack('N*', 0) . pack('N*', $timestamp);
        $hash = hash_hmac($this->algo, $time, $secretDecoded, true);
        $offset = ord($hash[-1]) & 0x0F;
        $code = (
            ((ord($hash[$offset])     & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8)  |
            (ord($hash[$offset + 3])  & 0xFF)
        ) % (10 ** $this->digits);
        return str_pad((string) $code, $this->digits, '0', STR_PAD_LEFT);
    }

    public function getUri(string $issuer, string $account): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=%s&digits=%d&period=%d',
            rawurlencode($issuer), rawurlencode($account),
            $this->secret, rawurlencode($issuer),
            strtoupper($this->algo), $this->digits, $this->period
        );
    }

    public static function generateRecoveryCodes(int $count = 8): array
    {
        return array_map(fn() =>
            strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4))),
            range(1, $count)
        );
    }

    private function base32Decode(string $input): string
    {
        $map = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
        $input = strtoupper(rtrim($input, '='));
        $buffer = $bitsLeft = 0;
        $result = '';
        foreach (str_split($input) as $char) {
            if (!isset($map[$char])) continue;
            $buffer  = ($buffer << 5) | $map[$char];
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $result   .= chr(($buffer >> ($bitsLeft - 8)) & 0xFF);
                $bitsLeft -= 8;
            }
        }
        return $result;
    }
}

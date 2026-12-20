<?php

declare(strict_types=1);

namespace Oikaze\Auth;

use Oikaze\Db\ActiveRecord;

/**
 * RFC 6238 TOTP (M30). Base32 secrets, ±$window step tolerance (default ±1),
 * SHA-1, 30-second steps — the authenticator-app standard.
 *
 *   $totp = new Totp();
 *   $secret = $totp->generateSecret();          // base32, 160 bits
 *   $code   = $totp->code($secret);
 *   $totp->verify($secret, (int) $userInput);   // now / ±1 step
 *
 * Enrollment URI (for QR codes): Totp::otpauthUri('My App', 'taro@example.com', $secret)
 */
final class Totp
{
    public const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(
        public int $digits = 6,
        public int $stepSeconds = 30,
        public string $digest = 'sha1',
    ) {
    }

    /** Random base32 secret (default 32 chars = 160 bits). */
    public function generateSecret(int $length = 32): string
    {
        $max = strlen(self::B32) - 1;
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::B32[random_int(0, $max)];
        }

        return $secret;
    }

    /**
     * The TOTP code for a secret and a moment (null = now). Also useful for
     * tests and the enrollment flow.
     */
    public function code(string $base32Secret, ?\DateTimeInterface $at = null): string
    {
        $counter = intdiv(($at ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->getTimestamp(), $this->stepSeconds);

        return self::hotp(self::decodeBase32($base32Secret), $counter, $this->digits, $this->digest);
    }

    /**
     * RFC 6238 verification with a ±$window step tolerance.
     * Timing-safe comparison for every tried step.
     */
    public function verify(string $base32Secret, string|int $code, ?\DateTimeInterface $at = null, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', (string) $code) ?? '';
        if (!ctype_digit($code)) {
            return false;
        }
        $at ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $counter = intdiv($at->getTimestamp(), $this->stepSeconds);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $candidate = self::hotp(self::decodeBase32($base32Secret), $counter + $offset, $this->digits, $this->digest);
            if (hash_equals($candidate, $code)) {
                return true;
            }
        }

        return false;
    }

    /** HOTP (RFC 4226) truncation for a counter (64-bit big-endian). */
    public static function hotp(string $binarySecret, int $counter, int $digits = 6, string $digest = 'sha1'): string
    {
        $hash = hash_hmac($digest, pack('J', $counter), $binarySecret, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * enrollment URI (QR-code ready): otpauth://totp/{label}?secret=...
     */
    public static function otpauthUri(
        string $issuer,
        string $account,
        string $base32Secret,
        int $digits = 6,
        int $stepSeconds = 30,
    ): string {
        $params = http_build_query([
            'secret' => $base32Secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => $digits,
            'period' => $stepSeconds,
        ]);

        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account) . '?' . $params;
    }

    /** base32 (RFC 4648, no padding) → raw bytes */
    public static function decodeBase32(string $input): string
    {
        $input = strtoupper(preg_replace('/[=\s]/', '', $input) ?? $input);
        $binary = 0;
        $bits = 0;
        $output = '';
        for ($i = 0; $i < strlen($input); $i++) {
            $pos = strpos(self::B32, $input[$i]);
            if ($pos === false) {
                continue;
            }
            $binary = ($binary << 5) | $pos;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($binary >> $bits) & 0xFF);
            }
        }

        return $output;
    }

    /** raw bytes → base32 (used when reading binary secrets); null when empty */
    public static function encodeBase32(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }
        $out = '';
        $bits = 0;
        $buffer = 0;
        for ($i = 0; $i < strlen($bytes); $i++) {
            $buffer = ($buffer << 8) | ord($bytes[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $out .= self::B32[($buffer >> $bits) & 0x1F];
            }
        }
        if ($bits > 0) {
            $out .= self::B32[($buffer << (5 - $bits)) & 0x1F];
        }

        return $out;
    }

    /**
     * Convenience for ActiveRecord-backed users: verifies against the
     * `two_factor_secret` attribute of the identity.
     */
    public function verifyIdentity(ActiveRecord $identity, string|int $code, ?\DateTimeInterface $at = null): bool
    {
        $secret = $identity->getAttributeValue('two_factor_secret');

        return is_string($secret) && $secret !== '' && $this->verify($secret, $code, $at);
    }
}

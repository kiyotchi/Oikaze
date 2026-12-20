<?php

declare(strict_types=1);

namespace Oikaze\Queue;

/**
 * HMAC-signed queue payloads (監査修正)。
 *
 * キューの payload 列(Redis/DB・改竄可能なストア)に SQLi 等で
 * ガジェットチェーン オブジェクトを書き込まれても、HMAC 検証で拒否できる。
 * 鍵未設定時は従来どおり無署名(下位互換)。
 *
 * Envelope: "h1|<hex hmac-sha256 of payload>|<payload>"
 */
final class PayloadSigner
{
    public const PREFIX = 'h1|';

    /** Wraps $payload with an HMAC when $key is a non-empty string. */
    public static function sign(string $payload, ?string $key): string
    {
        if ($key === null || $key === '') {
            return $payload;
        }

        return self::PREFIX . hash_hmac('sha256', $payload, $key) . '|' . $payload;
    }

    /**
     * Verifies a possibly-signed payload.
     *
     * @return string|null the bare payload, or null when invalid/unverifiable
     */
    public static function verify(string $payload, ?string $key): ?string
    {
        if (!str_starts_with($payload, self::PREFIX)) {
            // unsigned: reject only when a key was configured (fail-closed)
            return ($key === null || $key === '') ? $payload : null;
        }
        if ($key === null || $key === '') {
            return null; // signed but no key available
        }

        $rest = substr($payload, strlen(self::PREFIX));
        $sep = strpos($rest, '|');
        if ($sep === false) {
            return null;
        }
        $mac = substr($rest, 0, $sep);
        $bare = substr($rest, $sep + 1);
        if (!is_string($mac) || !hash_equals(hash_hmac('sha256', $bare, $key), $mac)) {
            return null;
        }

        return $bare;
    }
}

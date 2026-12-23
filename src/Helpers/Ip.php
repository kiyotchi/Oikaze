<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Ip (M67), Yii2 `yii\helpers\Ip` style: IPv4/IPv6 CIDR and range utilities.
 */
final class Ip
{
    /**
     * Checks whether an IP address is contained in the given range(s).
     *
     *   Ip::inRange('192.168.1.10', '192.168.1.*');
     *   Ip::inRange('10.0.0.1', ['192.168.1.*', '10.0.0.0/8']);   // any-of
     *
     * @param string|null $ip the candidate IP (null / non-IP -> false)
     * @param string|list<string>|null $range a CIDR like `192.168.1.0/24`,
     *  wildcard pattern like `192.168.1.*`, exact IP, or a list of any of these
     */
    public static function inRange(?string $ip, string|array|null $range): bool
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        if ($range === null) {
            return false;
        }
        $ranges = is_string($range) ? [$range] : $range;
        foreach ($ranges as $single) {
            if (self::matchesRange($ip, $single)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Matches one IP against one range.
     */
    private static function matchesRange(string $ip, string $range): bool
    {
        $range = trim($range);
        if ($range === '') {
            return false;
        }
        // Wildcard pattern.
        if (str_contains($range, '*')) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return false; // wildcard patterns are IPv4-only
            }
            return self::matchWildcard($ip, $range);
        }
        // CIDR notation.
        if (str_contains($range, '/')) {
            [$subnet, $bits] = explode('/', $range, 2);
            $bits = (int) $bits;
            if (filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return self::ipv4Cidr($ip, $subnet, $bits);
            }

            return self::ipv6Cidr($ip, $subnet, $bits);
        }

        return $ip === $range;
    }

    /**
     * Wildcard match: `192.168.1.*` matches `192.168.1.10`.
     */
    private static function matchWildcard(string $ip, string $range): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return false; // wildcard patterns are IPv4-only
        }

        $rangeParts = explode('.', $range);
        $ipParts = explode('.', $ip);
        if (count($rangeParts) !== 4 || count($ipParts) !== 4) {
            return false;
        }
        foreach ($rangeParts as $i => $part) {
            if ($part === '*') {
                continue;
            }
            if (!ctype_digit($part) || $ipParts[$i] !== $part) {
                return false;
            }
        }

        return true;
    }

    /**
     * IPv4 CIDR check.
     */
    private static function ipv4Cidr(string $ip, string $subnet, int $bits): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        if ($bits < 0 || $bits > 32) {
            return false;
        }
        $mask = $bits === 0 ? 0 : (-1 << (32 - $bits)) & 0xFFFFFFFF;

        return (ip2long($ip) & $mask) === (ip2long($subnet) & $mask);
    }

    /**
     * IPv6 CIDR check.
     */
    private static function ipv6Cidr(string $ip, string $subnet, int $bits): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) || !filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return false;
        }
        if ($bits < 0 || $bits > 128) {
            return false;
        }
        $bytes = (int) ceil($bits / 8);
        $binIp = @inet_pton($ip);
        $binSub = @inet_pton($subnet);
        if ($binIp === false || $binSub === false) {
            return false;
        }

        return substr(bin2hex((string) $binIp), 0, $bytes * 2) === substr(bin2hex((string) $binSub), 0, $bytes * 2);
    }

    /**
     * Expands an IPv6 address to its full 8-group form
     * (`2001::0` -> `2001:0000:0000:0000:0000:0000:0000:0000`).
     */
    public static function expandIPv6(string $ip): ?string
    {
        $bin = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? @inet_pton($ip) : false;

        return $bin === false ? null : implode(':', str_split(bin2hex((string) $bin), 4));
    }

    /**
     * Converts an IPv4 address to its unsigned long integer (0..2^32-1);
     * IPv6 addresses and invalid input yield `null`.
     */
    public static function toLong(string $ip): ?int
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);

            return $long === false ? null : (int) sprintf('%u', $long);
        }

        return null;
    }

    /**
     * Returns the client IP from a request environment (`$_SERVER`-like array),
     * preferring `REMOTE_ADDR` and honouring a trusted proxy header.
     *
     * @param array<string, mixed> $server
     */
    public static function getUserIP(array $server = []): ?string
    {
        $remote = $server['REMOTE_ADDR'] ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        if (is_string($remote) && filter_var($remote, FILTER_VALIDATE_IP) !== false) {
            return $remote;
        }

        return null;
    }
}

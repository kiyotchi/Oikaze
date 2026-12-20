<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ServerRequestInterface;
use Oikaze\Base\HttpException;

/**
 * API versioning helper (M29). Resolution order:
 *   1. `Accept-Version: vN` header
 *   2. structured `Accept` media range: `application/vnd.oikaze.vN+json`
 *   3. `?version=vN` query parameter
 *   4. $default
 *
 * Explicit versions outside $supported raise 406 Not Acceptable; a missing
 * one falls back to $default.
 */
final class ApiVersion
{
    public const MEDIA_RANGE_PATTERN = '/^application\/vnd\.([\w-]+)\.v(\d+)\+json$/i';

    /**
     * @param list<string> $supported e.g. ['v1', 'v2']
     */
    public static function resolve(ServerRequestInterface $request, array $supported = ['v1'], string $default = 'v1'): string
    {
        $version = self::candidate($request);

        if ($version === null) {
            return $default;
        }
        if (!in_array($version, $supported, true)) {
            throw new HttpException(
                406,
                'API version "' . $version . '" is not supported (available: ' . implode(', ', $supported) . ').',
            );
        }

        return $version;
    }

    /** The best-effort version hint of the request (null when absent). */
    public static function candidate(ServerRequestInterface $request): ?string
    {
        $header = trim($request->getHeaderLine('Accept-Version'));
        if ($header !== '') {
            return self::normalize($header);
        }

        foreach ($request->getHeader('Accept') as $acceptLine) {
            foreach (explode(',', $acceptLine) as $range) {
                if (preg_match(self::MEDIA_RANGE_PATTERN, trim((string) $range), $m) === 1) {
                    return 'v' . $m[2];
                }
            }
        }

        $query = $request->getQueryParams();
        if (is_string($query['version'] ?? null) && trim($query['version']) !== '') {
            return self::normalize(trim($query['version']));
        }

        return null;
    }

    private static function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        if (preg_match('/^v?\d+$/', $value) === 1) {
            return 'v' . ltrim($value, 'v');
        }

        return $value;
    }
}

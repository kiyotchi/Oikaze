<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * Cache key validation shared by PSR-6 and PSR-16 implementations.
 */
final class CacheKey
{
    /** PSR-6 / PSR-16 reserved characters: {}()/\@: */
    private const RESERVED_PATTERN = '/[{}()\/\\\\@:]/';

    public static function validate(string $key): void
    {
        if ($key === '' || preg_match(self::RESERVED_PATTERN, $key) === 1) {
            throw new InvalidArgumentException(
                'Invalid cache key "' . $key . '": keys must be non-empty and must not contain {}()/\\@:',
            );
        }
    }
}

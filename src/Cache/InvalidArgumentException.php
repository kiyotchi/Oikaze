<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * Thrown for invalid cache keys / arguments. Implements both the PSR-6 and
 * PSR-16 InvalidArgumentException interfaces so callers can catch either.
 */
final class InvalidArgumentException extends \InvalidArgumentException implements
    \Psr\Cache\InvalidArgumentException,
    \Psr\SimpleCache\InvalidArgumentException
{
}

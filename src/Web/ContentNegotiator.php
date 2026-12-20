<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ServerRequestInterface;
/**
 * Accept header parsing (M29):
 *
 *   ContentNegotiator::pick(['json', 'html'], $request)   // 'json' | 'html' | null
 *   $this->negotiate()                                    // Controller helper
 *
 * `Accept: application/json, text/html;q=0.8` ranks candidates by quality
 * value; a missing Accept header returns $default.
 */
final class ContentNegotiator
{
    /** media type => format */
    private const KNOWN_TYPES = [
        'application/json' => 'json',
        'text/json' => 'json',
        'application/*+json' => 'json',
        'text/html' => 'html',
        'text/*' => 'text',
        'text/plain' => 'text',
    ];

    private const DEFAULT_FORMAT_TYPES = [
        'json' => 'application/json',
        'html' => 'text/html',
        'text' => 'text/plain',
    ];

    /**
     * Chooses the best supported format for the request's Accept header.
     *
     * @param list<string> $supported subset of ['json', 'html', 'text', ...]
     * @return string|null null when nothing in Accept matches (caller decides)
     */
    public static function pick(ServerRequestInterface $request, array $supported, ?string $default = null, bool $useDefaultWhenMissing = true): ?string
    {
        $line = implode(', ', $request->getHeader('Accept'));
        if (trim($line) === '') {
            return $useDefaultWhenMissing ? $default : null;
        }

        /** @var list<array{type: string, q: float, i: int}> $candidates */
        $candidates = [];
        $index = 0;
        foreach (explode(',', $line) as $part) {
            $part = trim((string) $part);
            if ($part === '') {
                continue;
            }
            $type = '';
            $q = 1.0;
            foreach (explode(';', $part) as $i => $piece) {
                $piece = trim((string) $piece);
                if ($i === 0) {
                    $type = strtolower($piece);

                    continue;
                }
                if (str_starts_with($piece, 'q=')) {
                    $q = (float) substr($piece, 2);
                }
            }
            $candidates[] = ['type' => $type, 'q' => $q, 'i' => $index++];
        }

        usort($candidates, static fn (array $a, array $b): int
            => $b['q'] <=> $a['q'] ?: $a['i'] <=> $b['i']);

        foreach ($candidates as $candidate) {
            $format = self::match($candidate['type'], $supported);
            if ($format !== null) {
                return $format;
            }
        }

        return $useDefaultWhenMissing ? $default : null;
    }

    /** media type for a format (helper when building responses). */
    public static function typeOf(string $format): string
    {
        return self::DEFAULT_FORMAT_TYPES[strtolower($format)] ?? 'application/octet-stream';
    }

    /**
     * @param list<string> $supported
     */
    private static function match(string $type, array $supported): ?string
    {
        // exact
        $format = self::KNOWN_TYPES[$type] ?? null;
        if ($format !== null && in_array($format, $supported, true)) {
            return $format;
        }

        // wildcard suffixes: application/*+json handled by suffix match
        if (str_ends_with($type, '+json')) {
            return in_array('json', $supported, true) ? 'json' : null;
        }

        // */* accepts the first supported format
        if ($type === '*/*') {
            foreach ($supported as $format) {
                return (string) $format;
            }
        }

        return null;
    }
}

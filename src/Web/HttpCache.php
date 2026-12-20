<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Base\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * HTTP caching helpers (M29): ETag / Last-Modified generation and 304
 * short-circuits driven by If-None-Match / If-Modified-Since.
 *
 *   $etag = HttpCache::etag((string) $body);
 *   if (HttpCache::notModified($request, $etag)) {
 *       return HttpCache::notModifiedResponse(304);
 *   }
 *   $response = HttpCache::withValidators($response, $etag, $lastModified);
 */
final class HttpCache
{
    /** strong ETag (md5-based) for payload bytes */
    public static function etag(string $data): string
    {
        return '"' . md5($data) . '"';
    }

    /**
     * True when the client's validators match — the server may answer 304:
     * If-None-Match compared weakly (star or list, W/ prefixes ignored) and
     * If-Modified-Since compared by timestamp.
     */
    public static function notModified(
        ServerRequestInterface $request,
        ?string $etag = null,
        ?\DateTimeInterface $lastModified = null,
    ): bool {
        $ifNoneMatch = trim($request->getHeaderLine('If-None-Match'));
        if ($ifNoneMatch !== '') {
            if ($etag === null) {
                return false;
            }
            if ($ifNoneMatch === '*') {
                return true;
            }
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim((string) $candidate);
                if (str_starts_with($candidate, 'W/')) {
                    $candidate = substr($candidate, 2);
                }
                if ($candidate === $etag) {
                    return true;
                }
            }

            return false;
        }

        $ifModifiedSince = trim($request->getHeaderLine('If-Modified-Since'));
        if ($ifModifiedSince !== '' && $lastModified !== null) {
            $client = \DateTimeImmutable::createFromFormat('D, d M Y H:i:s T', $ifModifiedSince)
                ?: \DateTimeImmutable::createFromFormat(\DateTimeInterface::RFC1123, $ifModifiedSince);
            if ($client instanceof \DateTimeImmutable) {
                return $lastModified->getTimestamp() <= $client->getTimestamp();
            }
        }

        return false;
    }

    /**
     * The 304 response proper (empty body, no entity headers).
     */
    public static function notModifiedResponse(): ResponseInterface
    {
        return new Response(304);
    }

    /**
     * Adds ETag / Last-Modified validators to a response.
     */
    public static function withValidators(
        ResponseInterface $response,
        ?string $etag = null,
        ?\DateTimeInterface $lastModified = null,
    ): ResponseInterface {
        if ($etag !== null) {
            $response = $response->withHeader('ETag', $etag);
        }
        if ($lastModified !== null) {
            $formatted = \DateTimeImmutable::createFromInterface($lastModified)
                ->setTimezone(new \DateTimeZone('GMT'))
                // RFC7231 形式（定数は PHP 8.5 で非推奨）は GMT 固定なのでリテラルで書く
                ->format('D, d M Y H:i:s') . ' GMT';
            $response = $response->withHeader('Last-Modified', $formatted);
        }

        return $response;
    }

    /**
     * 304 short-circuit that also handles the Last-Modified header: combine
     * with `notModified()` at the start of an action.
     *
     * @throws HttpException never — helper only
     */
    public static function shortCircuit(
        ServerRequestInterface $request,
        ?string $etag = null,
        ?\DateTimeInterface $lastModified = null,
    ): ?ResponseInterface {
        return self::notModified($request, $etag, $lastModified) ? self::notModifiedResponse() : null;
    }
}

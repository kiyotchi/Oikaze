<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Serves published asset files ({@see \Oikaze\Assets\AssetManager}) from the
 * runtime directory for a given URL prefix.
 */
final class AssetsMiddleware implements MiddlewareInterface
{
    /** @var array<string, string> extension => content type */
    private const TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'mjs' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'map' => 'application/json',
    ];

    public function __construct(
        private readonly string $basePath,
        private readonly string $urlPrefix = '/assets/',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        if (!str_starts_with($path, $this->urlPrefix)) {
            return $handler->handle($request);
        }

        $relative = substr($path, \strlen($this->urlPrefix));
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            throw new \Oikaze\Base\NotFoundException();
        }

        $base = realpath($this->basePath);
        $file = $base !== false ? realpath($base . '/' . $relative) : false;

        if ($base === false || $file === false || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            throw new \Oikaze\Base\NotFoundException();
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $contentType = self::TYPES[$extension] ?? 'application/octet-stream';

        return new \Nyholm\Psr7\Response(200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ], self::content($file));
    }

    private static function content(string $file): string
    {
        $size = filesize($file);
        $length = $size === false ? 0 : max(0, $size);
        $stream = fopen($file, 'rb');
        if ($stream === false) {
            throw new \RuntimeException("Unable to read asset \"$file\".");
        }

        try {
            return $length > 0 ? (string) fread($stream, $length) : '';
        } finally {
            fclose($stream);
        }
    }
}

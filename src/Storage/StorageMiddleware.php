<?php

declare(strict_types=1);

namespace Oikaze\Storage;

use Oikaze\Base\NotFoundException;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Serves the public subtree of the storage root (`/storage/*` →
 * `storage/public/*`), matching AssetsMiddleware's traversal guards (M46).
 */
final class StorageMiddleware implements MiddlewareInterface
{
    private const TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain; charset=UTF-8',
        'csv' => 'text/csv; charset=UTF-8',
        'json' => 'application/json',
    ];

    public function __construct(
        private readonly string $baseDir,
        private readonly string $urlPrefix = '/storage/',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, $this->urlPrefix)) {
            return $handler->handle($request);
        }

        $notFound = static fn (): ResponseInterface => new Response(404, [], 'Not Found');

        $relative = substr($path, strlen($this->urlPrefix));
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            return $notFound();
        }

        $publicBase = realpath($this->baseDir . '/' . LocalFilesystemAdapter::PUBLIC_DIR);
        $file = $publicBase !== false ? realpath($publicBase . '/' . $relative) : false;

        if ($publicBase === false
            || $file === false
            || !is_file($file)
            || !str_starts_with($file, $publicBase . DIRECTORY_SEPARATOR)
        ) {
            return $notFound();
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $body = (string) file_get_contents($file);

        $headers = [
            'Content-Type' => self::TYPES[$extension] ?? 'application/octet-stream',
            'Cache-Control' => 'public, max-age=3600',
            // 監査修正: 上書き MIME スニッフィングを防ぐ。SVG はスクリプト実行
            // コンテキストを剥がすため sandbox CSP を付与
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($extension === 'svg' || $extension === 'svgz') {
            $headers['Content-Security-Policy'] = 'sandbox';
        }

        return new Response(200, $headers, $body);
    }
}

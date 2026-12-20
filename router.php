<?php

declare(strict_types=1);

// Router script for `php -S` (used by `bin/oikaze serve`).

$path = \parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?? '/';

// Serve existing static files straight from the document root.
if ($path !== '/' && \is_file(__DIR__ . '/example/public' . $path)) {
    return false;
}

require __DIR__ . '/example/index.php';

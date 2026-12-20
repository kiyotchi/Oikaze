<?php

declare(strict_types=1);

// `php -S 127.0.0.1:8080 -t public router.php` 用のルータースクリプト。
// 静的アセット（CSS/JS/画像）は public/ から直接配信し、
// .php（public/index.php と静的テンプレート public/*.php）はフロントコントローラ経由にする。
$path = \parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?? '/';

if ($path !== '/' && !\str_ends_with(\strtolower($path), '.php') && \is_file(__DIR__ . '/public' . $path)) {
    return false;
}

require __DIR__ . '/public/index.php';

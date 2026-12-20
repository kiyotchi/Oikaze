<?php
// @generated Oikaze — safe to regenerate
// Router script for the PHP built-in server (statics from ./public).
$path = \parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?? '/';

// CSS/JS/images are served directly; .php files (including static templates
// under public/) always go through the front controller.
if ($path !== '/' && !\str_ends_with(\strtolower($path), '.php') && \is_file(__DIR__ . '/public' . $path)) {
    return false;
}

require __DIR__ . '/public/index.php';

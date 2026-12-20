<?php

declare(strict_types=1);

// Front-controller shim for real webservers (Apache / nginx).
// アプリ本体は ../index.php。`php -S` の router.php 経由では直接そちらが使われる。
require __DIR__ . '/../index.php';

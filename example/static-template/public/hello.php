<?php

declare(strict_types=1);

// 素の PHP テンプレート（loadModelTemplate() / DB 不要）。
// URL: /hello?name=Oikaze （/hello.php も同じ）
$name = isset($_GET['name']) && is_string($_GET['name']) && $_GET['name'] !== '' ? $_GET['name'] : '世界';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hello — 静的テンプレート</title>
    <link rel="stylesheet" href="/assets/demo.css">
</head>
<body>
<header class="site-header">
    <h1>Hello, <?= $escape($name) ?>! <small>public/hello.php</small></h1>
    <nav><a href="/">← Home</a><a href="/customer">/customer</a></nav>
</header>
<main>
    <section class="card">
        <p>このページはコントローラもモデル定義も使わない、素の PHP 静的テンプレートです。</p>
        <ul>
            <li><code>$_GET['name']</code> = <code><?= $escape((string) ($_GET['name'] ?? '')) ?></code>（PSR-7 リクエストのクエリパラメータが同期されます）</li>
            <li><code>$_SERVER['REQUEST_METHOD']</code> = <code><?= $escape((string) ($_SERVER['REQUEST_METHOD'] ?? '')) ?></code></li>
            <li><code>$_SERVER['REQUEST_URI']</code> = <code><?= $escape((string) ($_SERVER['REQUEST_URI'] ?? '')) ?></code></li>
        </ul>
        <p><a href="/hello?name=<?= rawurlencode('Oikaze 太郎') ?>">/hello?name=Oikaze 太郎</a> で名前を変えて試せます。</p>
    </section>
</main>
</body>
</html>

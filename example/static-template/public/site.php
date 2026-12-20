<?php

declare(strict_types=1);

// 優先順位のデモ:
//   /site     → SiteController::actionIndex()（通常のコントローラが優先）
//   /site.php → この静的テンプレート（コントローラ解決が失敗したときのみフォールバック）
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>site.php — 静的テンプレート</title>
    <link rel="stylesheet" href="/assets/demo.css">
</head>
<body>
<header class="site-header">
    <h1>静的テンプレート: <code>public/site.php</code></h1>
    <nav><a href="/">← Home</a><a href="/site">/site（コントローラ）</a></nav>
</header>
<main>
    <section class="card">
        <p>このページは <code>/site.php</code> でのみ表示されます。</p>
        <p><code>/site</code> には同名の <code>SiteController</code> が存在するため、通常ルートが優先されて
            コントローラのランディングページが表示されます（静的テンプレートへのフォールバックは発生しません）。</p>
        <p><a href="/site">/site を開く</a></p>
    </section>
</main>
</body>
</html>

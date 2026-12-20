<?php

declare(strict_types=1);

/** @var \Oikaze\Web\Application $app */
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>静的テンプレート テストアプリ</title>
    <link rel="stylesheet" href="/assets/demo.css">
</head>
<body>
<header class="site-header">
    <h1>静的テンプレート テストアプリ <small>M17 demo</small></h1>
    <p>コントローラを書かずに <code>public/*.php</code> を URL から実行する「静的テンプレート」のデモです。</p>
</header>

<main>
    <section class="card">
        <h2>デモページ</h2>
        <ul class="links">
            <li>
                <a href="/customer">/customer</a> — <code>public/customer.php</code>。<code>loadModelTemplate()</code> + <code>createModelObject()</code> で
                顧客一覧（検索 <code>?q=</code> / <code>?city=</code>、動的ソート <code>?sort=-age</code>、ページング <code>?offset=5</code>、リレーション <code>$model-&gt;orders</code>）。
                <a href="/customer.php">/customer.php</a> でも同じページに解決されます。
            </li>
            <li>
                <a href="/orders">/orders</a> — <code>public/orders.php</code>。注文一覧（<code>?min_point=</code> の条件、<code>?sort=-ordered_at</code> の動的ソート、<code>offsetKey</code> 既定 <code>offset</code>、<code>limit</code> 10）。
            </li>
            <li>
                <a href="/hello?name=Oikaze">/hello?name=Oikaze</a> — <code>public/hello.php</code>。<code>loadModelTemplate()</code> 不要の素の PHP テンプレート（<code>$_GET</code> が同期されます）。
            </li>
            <li>
                <a href="/site.php">/site.php</a> — <code>public/site.php</code>。同名の <a href="/site">/site</a> はこの <code>SiteController</code> が優先されるため、
                静的テンプレートは <code>.php</code> 付き URL でのみ実行されます（Controller 優先のデモ）。
            </li>
            <li>
                <a href="/assets/demo.css">/assets/demo.css</a> — <code>public/assets/demo.css</code>。router.php が静的アセットを直接配信します。
            </li>
            <li>
                <a href="/site/info">/site/info</a> — コントローラの JSON アクション（参考）。
            </li>
        </ul>
    </section>

    <section class="card">
        <h2>試し方の例</h2>
        <ul>
            <li><a href="/customer?q=Tokyo">/customer?q=Tokyo</a>（name / city の OR LIKE 検索）</li>
            <li><a href="/customer?city=Tokyo&amp;sort=-age">/customer?city=Tokyo&amp;sort=-age</a>（完全一致 + 降順ソート）</li>
            <li><a href="/customer?sort=not_allowed">/customer?sort=not_allowed</a>（ホワイトリスト外 → 静的 <code>orderBy</code> にフォールバック）</li>
            <li><a href="/customer?offset=20">/customer?offset=20</a>（limit 5 のページング）</li>
            <li><a href="/orders?min_point=300&amp;sort=-point">/orders?min_point=300&amp;sort=-point</a>（<code>&gt;=</code> 条件 + 動的ソート）</li>
            <li><a href="/order_unknown">/order_unknown</a>（テンプレートが無い URL は 404）</li>
        </ul>
    </section>
</main>

<footer class="site-footer">
    <p>静的テンプレートの仕様は <code>document/希望機能/静的テンプレート.md</code> を参照。</p>
</footer>
</body>
</html>

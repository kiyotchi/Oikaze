<?php

declare(strict_types=1);

/**
 * 静的テンプレートのメインデモ: 顧客一覧
 *
 *   URL:      /customer または /customer.php
 *   検索:     ?q=...（name / city の OR LIKE）, ?city=...（完全一致）
 *   動的ソート: ?sort=name, ?sort=-age など（sortable ホワイトリスト）
 *   ページング: ?offset=5（limit 5）
 *   リレーション: $model->orders（遅延ロード・hasMany）
 */

loadModelTemplate();

$modelTemplate = [
    'tableName' => 'customers',         // 必須
    'key' => 'id',                      // 必須
    'query' => [],                      // 条件は下で組み立てる（複数は AND 結合）
    'orderBy' => ['id' => 'ASC'],       // 静的 orderBy（動的ソートが無いときの既定）
    'sortable' => ['id', 'name', 'city', 'age', 'created_at'], // 動的ソート許可カラム
    'sortKey' => 'sort',
    'offsetKey' => 'offset',
    'limit' => 5,
    'relation' => [[
        'tableName' => 'orders',
        'key' => 'id',
        'objectName' => 'orders',
        'relation' => ['customer_id' => 'id'], // 関連先カラム => 親カラム
        'orderBy' => ['ordered_at' => 'DESC', 'id' => 'DESC'],
    ]],
];

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$city = isset($_GET['city']) && is_string($_GET['city']) ? trim($_GET['city']) : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : '';

if ($q !== '') {
    // OR と入れ子の例: name LIKE '%q%' OR city LIKE '%q%'
    $modelTemplate['query'][] = [
        'OR',
        ['LIKE', 'name', $q],
        ['LIKE', 'city', $q],
    ];
}
if ($city !== '') {
    $modelTemplate['query'][] = ['=', 'city', $city];
}

$modelObject = createModelObject($modelTemplate); // loadModelTemplate() 未呼び出しなら例外

$models = $modelObject['model'];   // 常に配列（0 件なら []）
$count = $modelObject['count'];    // 条件一致の総件数
$offset = $modelObject['offset'];
$limit = $modelObject['limit'];

$escape = static fn (mixed $value): string => htmlspecialchars(
    is_scalar($value) || $value === null ? (string) $value : '',
    ENT_QUOTES,
    'UTF-8',
);

$buildUrl = static function (array $override = []) use ($q, $city, $sort): string {
    $params = array_filter(
        array_merge(['q' => $q, 'city' => $city, 'sort' => $sort], $override),
        static fn (mixed $value): bool => $value !== '' && $value !== null,
    );

    return '/customer' . ($params === [] ? '' : '?' . http_build_query($params));
};

$sortLink = static function (string $column) use ($sort, $buildUrl): string {
    $next = $sort === $column ? '-' . $column : $column;

    return $buildUrl(['sort' => $next]);
};

$sortMark = static function (string $column) use ($sort): string {
    if ($sort === $column) {
        return ' ▲';
    }

    return $sort === '-' . $column ? ' ▼' : '';
};

$cities = ['Tokyo', 'Osaka', 'Nagoya', 'Fukuoka'];
$shownFrom = $count === 0 ? 0 : $offset + 1;
$shownTo = min($offset + $limit, $count);
$prevOffset = max(0, $offset - $limit);
$nextOffset = $offset + $limit;
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>顧客一覧 — 静的テンプレート</title>
    <link rel="stylesheet" href="/assets/demo.css">
</head>
<body>
<header class="site-header">
    <h1>顧客一覧 <small>静的テンプレート <code>public/customer.php</code></small></h1>
    <nav>
        <a href="/">← Home</a>
        <a href="/orders">/orders</a>
        <a href="/hello">/hello</a>
        <a href="/customer">/customer</a>
        <a href="/customer.php">/customer.php</a>
    </nav>
</header>

<main>
    <section class="card">
        <form method="get" action="/customer" class="filters">
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="text" name="q" value="<?= $escape($q) ?>" placeholder="名前・都市を LIKE 検索">
            <select name="city">
                <option value="">都市を選択（完全一致）</option>
                <?php foreach ($cities as $option): ?>
                    <option value="<?= $escape($option) ?>"<?= $city === $option ? ' selected' : '' ?>><?= $escape($option) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">検索</button>
            <a href="/customer">クリア</a>
        </form>

        <div class="summary">
            <span>
                全 <?= (int) $count ?> 件中 <?= (int) $shownFrom ?>〜<?= (int) $shownTo ?> 件
                （offset=<?= (int) $offset ?> / limit=<?= (int) $limit ?>）
            </span>
            <span>
                並び順: <code><?= $escape($sort !== '' ? $sort : 'id ASC（静的 orderBy）') ?></code>
            </span>
        </div>

        <?php if ($models === []): ?>
            <p class="empty">該当する顧客がありません。</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th><a href="<?= $escape($sortLink('id')) ?>">ID<?= $escape($sortMark('id')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('name')) ?>">顧客名<?= $escape($sortMark('name')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('city')) ?>">都市<?= $escape($sortMark('city')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('age')) ?>">年齢<?= $escape($sortMark('age')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('created_at')) ?>">登録日<?= $escape($sortMark('created_at')) ?></a></th>
                    <th>注文（リレーション）</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($models as $model): ?>
                    <?php $orders = $model->orders; /* 遅延ロード（インスタンス内キャッシュ） */ ?>
                    <tr>
                        <td><?= (int) $model->id ?></td>
                        <td><?= $escape($model->name) ?></td>
                        <td><?= $escape($model->city) ?></td>
                        <td><?= (int) $model->age ?></td>
                        <td><?= $escape($model->created_at) ?></td>
                        <td>
                            <details>
                                <summary>
                                    <?= count($orders) ?> 件 /
                                    合計 <?= (int) array_sum(array_map(static fn ($order): int => (int) $order->point, $orders)) ?> pt
                                </summary>
                                <?php if ($orders !== []): ?>
                                    <ul>
                                        <?php foreach ($orders as $order): ?>
                                            <li>
                                                <?= $escape($order->ordered_at) ?> —
                                                <?= $escape($order->item) ?>（<?= (int) $order->point ?> pt）
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <nav class="pager">
            <?php if ($offset > 0): ?>
                <a href="<?= $escape($buildUrl(['offset' => $prevOffset])) ?>">← 前へ</a>
            <?php endif; ?>
            <?php if ($nextOffset < $count): ?>
                <a href="<?= $escape($buildUrl(['offset' => $nextOffset])) ?>">次へ →</a>
            <?php endif; ?>
        </nav>
    </section>
</main>

<footer class="site-footer">
    <p>
        <code>ModelRecord</code> の属性アクセス（<code>$model-&gt;name</code> / <code>$model['name']</code>）、
        リレーション（<code>$model-&gt;orders</code>）をデモ表示しています。
    </p>
</footer>
</body>
</html>

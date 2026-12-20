<?php

declare(strict_types=1);

/**
 * 静的テンプレートのデモ: 注文一覧
 *
 *   URL:      /orders
 *   検索:     ?item=...（LIKE）, ?min_point=...（>= 条件）
 *   動的ソート: ?sort=-point, ?sort=ordered_at など
 *   ページング: ?offset=10（limit 10・offsetKey は既定の offset）
 */

loadModelTemplate();

$item = isset($_GET['item']) && is_string($_GET['item']) ? trim($_GET['item']) : '';
$minPointRaw = isset($_GET['min_point']) && is_string($_GET['min_point']) ? trim($_GET['min_point']) : '';
$minPoint = ctype_digit($minPointRaw) ? (int) $minPointRaw : null;
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : '';

$modelTemplate = [
    'tableName' => 'orders',
    'key' => 'id',
    'query' => [],
    'orderBy' => ['ordered_at' => 'DESC', 'id' => 'DESC'],
    'sortable' => ['id', 'customer_id', 'item', 'point', 'ordered_at'],
    'limit' => 10,
];

if ($item !== '') {
    $modelTemplate['query'][] = ['LIKE', 'item', $item];
}
if ($minPoint !== null) {
    $modelTemplate['query'][] = ['>=', 'point', $minPoint];
}

$modelObject = createModelObject($modelTemplate);
$models = $modelObject['model'];
$count = $modelObject['count'];
$offset = $modelObject['offset'];
$limit = $modelObject['limit'];

$escape = static fn (mixed $value): string => htmlspecialchars(
    is_scalar($value) || $value === null ? (string) $value : '',
    ENT_QUOTES,
    'UTF-8',
);

$buildUrl = static function (array $override = []) use ($item, $minPointRaw, $sort): string {
    $params = array_filter(
        array_merge(['item' => $item, 'min_point' => $minPointRaw, 'sort' => $sort], $override),
        static fn (mixed $value): bool => $value !== '' && $value !== null,
    );

    return '/orders' . ($params === [] ? '' : '?' . http_build_query($params));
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

$prevOffset = max(0, $offset - $limit);
$nextOffset = $offset + $limit;
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>注文一覧 — 静的テンプレート</title>
    <link rel="stylesheet" href="/assets/demo.css">
</head>
<body>
<header class="site-header">
    <h1>注文一覧 <small>静的テンプレート <code>public/orders.php</code></small></h1>
    <nav>
        <a href="/">← Home</a>
        <a href="/customer">/customer</a>
        <a href="/orders">/orders</a>
    </nav>
</header>

<main>
    <section class="card">
        <form method="get" action="/orders" class="filters">
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="text" name="item" value="<?= $escape($item) ?>" placeholder="商品名を LIKE 検索">
            <input type="number" name="min_point" value="<?= $escape($minPointRaw) ?>" min="0" step="100" placeholder="最小ポイント（以上）">
            <button type="submit">検索</button>
            <a href="/orders">クリア</a>
        </form>

        <div class="summary">
            <span>
                全 <?= (int) $count ?> 件中 <?= $count === 0 ? 0 : (int) ($offset + 1) ?>〜<?= (int) min($offset + $limit, $count) ?> 件
                （offset=<?= (int) $offset ?> / limit=<?= (int) $limit ?>）
            </span>
            <span>並び順: <code><?= $escape($sort !== '' ? $sort : 'ordered_at DESC（静的 orderBy）') ?></code></span>
        </div>

        <?php if ($models === []): ?>
            <p class="empty">該当する注文がありません。</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th><a href="<?= $escape($sortLink('id')) ?>">ID<?= $escape($sortMark('id')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('customer_id')) ?>">顧客ID<?= $escape($sortMark('customer_id')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('item')) ?>">商品<?= $escape($sortMark('item')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('point')) ?>">ポイント<?= $escape($sortMark('point')) ?></a></th>
                    <th><a href="<?= $escape($sortLink('ordered_at')) ?>">注文日時<?= $escape($sortMark('ordered_at')) ?></a></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($models as $model): ?>
                    <tr>
                        <td><?= (int) $model->id ?></td>
                        <td>#<?= (int) $model->customer_id ?></td>
                        <td><?= $escape($model->item) ?></td>
                        <td><?= (int) $model->point ?></td>
                        <td><?= $escape($model->ordered_at) ?></td>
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
    <p>複数の query 条件（LIKE + &gt;=）は AND で結合されます。動的ソートは <code>sortable</code> の範囲内のみ有効です。</p>
</footer>
</body>
</html>

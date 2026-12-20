<?php
// @generated Oikaze — safe to regenerate
/**
 * Edit form for \Example\models\Message
 * @var \Example\models\Message $item
 * @var string $route
 * @var string $csrf
 */
use Oikaze\Web\Html;

$firstError = static fn (string $attribute): ?string => $item->getFirstErrors()[$attribute] ?? null;

?>
<div class="max-w-xl mx-auto">
    <h1 class="text-xl font-bold mb-6">編集 #<?= (int) $item?->id ?></h1>

    <form method="post" action="/<?= Html::encode(ltrim($route, '/')) ?>/edit/<?= (int) $item?->id ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <div>
            <label for="author" class="block text-sm font-medium text-slate-700 mb-1">author</label>
            <input type="text" name="author" value="<?= Html::encode((string) $item?->author) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            <?= Html::firstError($item, 'author') ?>
        </div>
        <div>
            <label for="body" class="block text-sm font-medium text-slate-700 mb-1">body</label>
            <?= Html::textarea('body', (string) $item?->body, ['rows' => 4, 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500']) ?>
            <?= Html::firstError($item, 'body') ?>
        </div>
        <div>
            <?= Html::button('保存', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
        </div>
    </form>
</div>
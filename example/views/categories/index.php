<?php
// @generated Oikaze — safe to regenerate
/**
 * CRUD index (GridView) for \Example\models\Category
 * @var string $route
 * @var string $gridHtml
 */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">一覧</h1>
        <?= Html::a('新規作成', Url::to($route . '/create'), ['class' => 'rounded-lg bg-sky-600 px-4 py-2 text-white text-sm hover:bg-sky-500']) ?>
    </div>
    <?= $gridHtml ?>
</div>

<?php
// @generated Oikaze — safe to regenerate
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;
/**

 * Detail view for %MODEL%

 * @var %MODEL% $item

 * @var string $route

 */



?>

<div class="max-w-2xl mx-auto">

    <h1 class="text-xl font-bold mb-4">#<?= (int) $item?->%PK% ?></h1>

    <dl class="bg-white rounded-xl border border-slate-200 p-6 mb-6 space-y-3">

%ROWS%

    </dl>

    <?= Html::a('← 一覧へ', Url::to($route), ['class' => 'text-sky-600 hover:underline']) ?>

</div>


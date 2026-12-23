<?php
// @generated Oikaze — safe to regenerate
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;
/**

 * Edit form for %MODEL%

 * @var %MODEL% $item

 * @var string $route

 * @var string $csrf

 */



$firstError = static fn (string $attribute): ?string => $item->getFirstErrors()[$attribute] ?? null;



?>

<div class="max-w-xl mx-auto">

    <h1 class="text-xl font-bold mb-6">編集 #<?= (int) $item?->%PK% ?></h1>



    <?php $form = \Oikaze\View\ActiveForm::begin(Url::to($route . '/edit/' . (int) $item?->%PK%), ['csrf' => $csrf, 'class' => 'bg-white rounded-xl border border-slate-200 p-6 space-y-5']); ?>

%INPUTS%

        <div>

            <?= Html::submitButton('保存', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>

        </div>

    <?= \Oikaze\View\ActiveForm::end() ?>

</div>


<?php
// @generated Oikaze — safe to regenerate
/**
 * Edit form for \Example\models\Message
 * @var \Example\models\Message $item
 * @var string $route
 * @var string $csrf
 */

use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-xl mx-auto">
    <h1 class="text-xl font-bold mb-6">編集 #<?= (int) $item?->id ?></h1>

    <?php $form = \Oikaze\View\ActiveForm::begin(Url::to($route . '/edit/' . (int) $item?->id), ['csrf' => $csrf, 'class' => 'bg-white rounded-xl border border-slate-200 p-6 space-y-5']); ?>
        <?= $form->field($item, 'author')->textInput() ?>
        <?= $form->field($item, 'body')->textarea() ?>
        <?= $form->field($item, 'status')->textInput() ?>
        <?= $form->field($item, 'is_public')->textInput(['type' => 'number']) ?>
        <?= $form->field($item, 'category_id')->dropDownList(\Example\models\Category::dropdown(), ['prompt' => '— 未選択 —']) ?>
        <div>
            <?= Html::submitButton('保存', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
        </div>
    <?= \Oikaze\View\ActiveForm::end() ?>
</div>
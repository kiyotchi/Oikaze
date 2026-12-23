<?php
// @generated Oikaze — safe to regenerate
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;
use Oikaze\Soyokaze\GeneratedCode;

/**
 * Standalone form view for %SINGULAR%
 * @var string $route
 * @var \Oikaze\Base\FormModel $form
 */


?>
<div class="max-w-xl mx-auto">
    <h1 class="text-xl font-bold mb-6">%TITLE%</h1>

    <?php /* フォームの送信先は使用するエンドポイントに合わせて変更してください */ ?>
    <form method="post" action="<?= Url::to($route) ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField((string) ($csrf ?? '')) ?>
        <div>
            <?= Html::button(%SUBMIT%, ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
        </div>
    </form>
</div>

<?php

declare(strict_types=1);

use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

/**
 * Login form.
 *
 * @var string|null $error
 * @var string $csrf
 */
?>
<div class="max-w-sm mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">ログイン</h1>

    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
            <?= Html::encode($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= Url::to('/auth/login') ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <div>
            <?= Html::label('メールアドレス', 'email', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
            <?= Html::input('email', 'email', '', [
                'id' => 'email',
                'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
            ]) ?>
        </div>
        <div>
            <?= Html::label('パスワード', 'password', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
            <?= Html::input('password', 'password', '', [
                'id' => 'password',
                'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500',
            ]) ?>
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
            <?= Html::input('checkbox', 'rememberMe', '1', []) ?>
            ログインを保持する（14日）
        </label>
        <div class="flex gap-3 items-center">
            <?= Html::submitButton('ログイン', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
            <span class="text-xs text-slate-400">demo@oikaze.dev / password123</span>
        </div>
    </form>
</div>

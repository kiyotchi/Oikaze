<?php

declare(strict_types=1);


/**
 * @var string $content
 * @var View $view
 */
$view->registerAsset(\Example\assets\AppAsset::class);
$view->setTitle('Oikaze Example');
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $view->head() ?>
</head>
<body class="bg-slate-50 text-slate-900">
    <header class="bg-white border-b border-slate-200">
        <nav class="max-w-4xl mx-auto px-6 py-4 flex gap-6 text-sm font-medium items-center">
            <a href="/" class="text-sky-700 hover:text-sky-500">Home</a>
            <a href="/messages" class="text-slate-600 hover:text-slate-900">Messages</a>
            <span class="flex-1"></span>
            <?php if ($user->isGuest()): ?>
                <a href="/auth/login" class="text-slate-600 hover:text-slate-900">ログイン</a>
            <?php else: ?>
                <span class="text-slate-500 text-xs">Logged in: <?= \Oikaze\Helpers\Html::encode((string) $user->getIdentity()?->name) ?></span>
                <a href="/auth/logout" class="text-slate-400 hover:text-slate-800 text-xs">ログアウト</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="max-w-4xl mx-auto px-6 py-10">
        <?= $content ?>
    </main>
</body>
</html>

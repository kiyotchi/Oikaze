<?php
// @generated Oikaze — safe to regenerate
/**
 * @var string $content
 * @var \Oikaze\View\View $view
 * @var \Oikaze\Auth\User $user
 * @var array<string, string> $flash
 * @var array<int|string, string|null> $breadcrumbs M101(コントローラーが設定・無指定なら空)
 * @var array<string, mixed> $params
 */
use Oikaze\Helpers\Html;
use Oikaze\View\Breadcrumbs;

$view->registerAsset(\%NS%\assets\AppAsset::class);
?>
<!doctype html>
<html lang="<?= htmlspecialchars(\Oikaze\Base\I18N::locale(), ENT_QUOTES) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($view->title ?: \Oikaze\Base\I18N::appName(), ENT_QUOTES) ?></title>
    <?= $view->head() ?>
</head>
<body class="bg-slate-50 text-slate-900 flex flex-col min-h-screen">
    <header class="bg-white border-b border-slate-200">
        <nav class="max-w-4xl mx-auto px-6 py-4 flex gap-5 text-sm font-medium items-center">
            <a href="/" class="font-semibold text-slate-900 hover:text-sky-600"><?= Html::encode(\Oikaze\Base\I18N::appName()) ?></a>
            <a href="/" class="text-slate-600 hover:text-slate-900">Home</a>
            <span class="flex-1"></span>
            <?php if ($user->isGuest()): ?>
                <a href="/auth/login" class="text-slate-600 hover:text-slate-900">ログイン</a>
            <?php else: ?>
                <span class="text-slate-500 text-xs"><?= Html::encode((string) $user->getIdentity()?->name) ?></span>
                <a href="/auth/logout" class="text-slate-400 hover:text-slate-800 text-xs">ログアウト</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="flex-1 w-full max-w-4xl mx-auto px-6 py-10">
        <?php if (($breadcrumbs ?? []) !== []): ?>
            <?= Breadcrumbs::widget($breadcrumbs) ?>
        <?php endif; ?>
        <?php foreach (($flash ?? []) as $flashKey => $flashItems): ?>
            <?php foreach ((array) $flashItems as $flashItem): ?>
                <div class="mb-4 rounded-lg border px-4 py-2.5 text-sm
                    <?= $flashKey === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : ($flashKey === 'error' ? 'bg-red-50 text-red-700 border-red-200'
                        : ($flashKey === 'warning' ? 'bg-amber-50 text-amber-800 border-amber-200'
                        : 'bg-sky-50 text-sky-800 border-sky-200')) ?>">
                    <?= Html::encode((string) $flashItem) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
    <footer class="text-center text-xs text-slate-400 py-6">
        <?= Html::encode(\Oikaze\Base\I18N::appName()) ?> — powered by Oikaze
    </footer>
</body>
</html>

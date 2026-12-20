<?php
// @generated Oikaze — safe to regenerate
?>
<!doctype html>
<html lang="<?= htmlspecialchars(\Oikaze\Base\I18N::locale(), ENT_QUOTES) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($view->title ?: \Oikaze\Base\I18N::appName(), ENT_QUOTES) ?></title>
    <?php $view->registerAsset(\%NS%\assets\AppAsset::class); ?>
    <?= $view->head() ?>
</head>
<body class="bg-slate-50 text-slate-900">
    <main class="max-w-4xl mx-auto px-6 py-10">
        <?= $content ?>
    </main>
</body>
</html>

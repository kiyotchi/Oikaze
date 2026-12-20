<?php
// @generated Oikaze — safe to regenerate
?>
<!doctype html>
<html lang="<?= htmlspecialchars(\Oikaze\Base\I18N::locale(), ENT_QUOTES) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($view->title ?: '%TITLE% Module', ENT_QUOTES) ?></title>
    <?= $view->head() ?>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="border-b bg-slate-900 text-white">
        <div class="max-w-5xl mx-auto px-6 py-3 text-sm font-semibold">%TITLE% Module</div>
    </div>
    <main class="max-w-5xl mx-auto px-6 py-10">
        <?= $content ?>
    </main>
</body>
</html>

<?php
// @generated Oikaze — safe to regenerate
/**
 * SPA shell (customizable). Provided variables:
 *
 * @var array<string, mixed> $boot    boot payload (url/route/locale/csrf/user/flash/config)
 * @var string $bootJson              XSS-safe JSON for the boot tag
 * @var string $bootTag               ready-made boot <script> tag (nonce aware)
 * @var string $mountId
 * @var string $title
 * @var string|null $cspNonce
 * @var list<string> $styles / $scripts / $runtime / $preloads (URL lists)
 * @var string $styleTags / $preloadTags / $scriptTags (ready HTML)
 */
use Oikaze\Helpers\Html;
?>
<!DOCTYPE html>
<html lang="<?= Html::encode((string) $boot['locale']) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($title) ?></title>
    <?= $styleTags ?>
    <?= $preloadTags ?>
    <?= $bootTag ?>
</head>
<body class="bg-slate-50 min-h-screen">
    <div id="<?= Html::encode($mountId) ?>"></div>
    <?= $scriptTags ?>
</body>
</html>

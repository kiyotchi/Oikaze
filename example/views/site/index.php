<?php

declare(strict_types=1);

use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

/**
 * Example home page (rendered into the main layout).
 *
 * @var string $name
 * @var int $messageCount
 */
?>
<section class="text-center py-10">
    <p class="text-sm uppercase tracking-widest text-sky-600 mb-3">Oikaze Framework · M3</p>
    <h1 class="text-5xl font-bold mb-4">Hello, <?= Html::encode($name) ?>!</h1>
    <p class="text-slate-600 mb-8">
        View + AssetBundle + Tailwind が動作中（PHP <?= Html::encode(PHP_VERSION) ?>）
    </p>
    <div class="flex gap-4 justify-center">
        <?= Html::a('Messages CRUD →', Url::to('/messages'), ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white hover:bg-sky-500']) ?>
        <?= Html::a('JSON API', Url::to('/site/info'), ['class' => 'rounded-lg border border-slate-300 px-5 py-2.5 hover:bg-slate-100']) ?>
    </div>
</section>

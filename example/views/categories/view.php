<?php
// @generated Oikaze — safe to regenerate
/**
 * Detail view for \Example\models\Category
 * @var \Example\models\Category $item
 * @var string $route
 */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-2xl mx-auto">
    <h1 class="text-xl font-bold mb-4">#<?= (int) $item?->id ?></h1>
    <dl class="bg-white rounded-xl border border-slate-200 p-6 mb-6 space-y-3">
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">id</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->id) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">name</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->name) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">created_at</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->created_at) ?></dd></div>
    </dl>
    <?php $messages = $item?->messages ?? []; ?>
    <?php if ($messages !== []) : ?>
    <section class="mb-6">
        <h2 class="text-lg font-bold mb-3">関連メッセージ（<?= \count($messages) ?> 件）</h2>
        <ul class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
            <?php foreach ($messages as $message) : ?>
            <li class="flex items-start gap-3 px-4 py-3">
                <span class="mt-0.5 rounded-full bg-slate-100 px-2 py-0.5 text-xs whitespace-nowrap text-slate-600"><?= Html::encode($message->author ?? '') ?></span>
                <div class="flex-1 min-w-0">
                    <a href="<?= Html::encode(Url::to('/messages/view', ['id' => $message->id])) ?>" class="block truncate hover:underline">
                        <?= Html::encode(\Oikaze\Helpers\StringHelper::truncate($message->body ?? '', 80)) ?>
                        <?php if ($message->status === 'published') : ?><span class="ml-1 text-emerald-600">·</span><?php endif ?>
                    </a>
                    <p class="text-xs text-slate-400 mt-0.5"><?= Html::encode($message->created_at ?? '') ?></p>
                </div>
            </li>
            <?php endforeach ?>
        </ul>
    </section>
    <?php endif ?>
    <?= Html::a('← 一覧へ', Url::to($route), ['class' => 'text-sky-600 hover:underline']) ?>
</div>
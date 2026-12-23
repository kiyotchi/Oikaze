<?php
// @generated Oikaze — safe to regenerate
/**
 * Detail view for \Example\models\Message
 * @var \Example\models\Message $item
 * @var string $route
 */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-2xl mx-auto">
    <h1 class="text-xl font-bold mb-4">#<?= (int) $item?->id ?></h1>
    <dl class="bg-white rounded-xl border border-slate-200 p-6 mb-6 space-y-3">
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">id</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->id) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">author</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->author) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">body</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->body) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">status</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->status) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">is_public</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->is_public) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">カテゴリ</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) ($item?->category?->getAttributeValue('name') ?? '—')) ?></dd></div>
        <div class="py-2 border-b border-slate-100 last:border-0"><dt class="text-xs text-slate-400">created_at</dt><dd class="text-sm text-slate-800"><?= Html::encode((string) $item?->created_at) ?></dd></div>
    </dl>
    <?= Html::a('← 一覧へ', Url::to($route), ['class' => 'text-sky-600 hover:underline']) ?>
</div>
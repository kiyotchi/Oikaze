<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI generator index page.
 * @var list<string> $generators
 */
?>
<div class="max-w-3xl mx-auto py-12">
    <h1 class="text-3xl font-bold mb-2">Soyokaze Code Generators</h1>
    <p class="text-slate-500 mb-8">Gii 相当 — ジェネレータを選んでプレビュー → 適用。</p>

    <ul class="space-y-3">
<?php foreach ($generators as $generator): ?>
        <li class="bg-white rounded-xl border border-slate-200 p-5 flex items-center justify-between">
            <span class="font-semibold text-slate-800"><?= Html::encode($generator) ?></span>
            <a href="/soyokaze/form/<?= Html::encode($generator) ?>"
               class="rounded-lg bg-sky-600 px-4 py-2 text-white text-sm hover:bg-sky-500">開く →</a>
        </li>
<?php endforeach; ?>
    </ul>
</div>

<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI generator option form.
 * @var string $generator
 * @var list<array{name: string, label: string, value: string, type: string}> $fields
 * @var string $csrf
 */
?>
<div class="max-w-2xl mx-auto py-12">
    <h1 class="text-2xl font-bold mb-2"><?= Html::encode($generator) ?></h1>
    <p class="text-slate-500 mb-6">オプションを入力してプレビューします。</p>

    <form method="post" action="/soyokaze/preview/<?= Html::encode($generator) ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= \Oikaze\Web\Html::csrfField($csrf) ?>
<?php foreach ($fields as $field): ?>
        <label class="block">
            <span class="block text-sm font-semibold text-slate-700 mb-1"><?= Html::encode($field['label']) ?></span>
<?php if ($field['type'] === 'checkbox'): ?>
            <input type="checkbox" class="mr-2" name="args[<?= Html::encode($field['name']) ?>]" value="1"
                   <?= $field['value'] !== '' ? 'checked' : '' ?>>
<?php elseif ($field['type'] === 'textarea'): ?>
            <textarea name="args[<?= Html::encode($field['name']) ?>]" rows="3" class="w-full border border-slate-300 rounded-md px-3 py-2 text-sm"
                      placeholder="index, view, create"><?= Html::encode($field['value']) ?></textarea>
<?php else: ?>
            <input type="text" name="args[<?= Html::encode($field['name']) ?>]" value="<?= Html::encode($field['value']) ?>"
                   class="w-full border border-slate-300 rounded-md px-3 py-2 text-sm">
<?php endif; ?>
        </label>
<?php endforeach; ?>
        <button type="submit"
                class="rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500">プレビュー</button>
        <a href="/soyokaze" class="ml-3 text-sm text-slate-500 hover:text-slate-800">← 戻る</a>
    </form>
</div>

<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI preview page.
 * @var string $generator
 * @var list<array{path: string, status: string, diff: array{addedCount: int, changed: list<array{line: int, old: string, new: string}>}, hunks: string}}> $entries
 * @var array<string, mixed> $args
 * @var string $csrf
 */
?>
<div class="max-w-4xl mx-auto py-12">
    <h1 class="text-2xl font-bold mb-2"><?= Html::encode($generator) ?> プレビュー</h1>
    <p class="text-slate-500 mb-6">生成先に基づくプレビュー。チェックしたファイルのみ適用されます。</p>

    <form method="post" action="/soyokaze/apply/<?= Html::encode($generator) ?>">
        <?= \Oikaze\Web\Html::csrfField($csrf) ?>

        <?php foreach ($args as $key => $value): ?>
            <?php if (is_scalar($value)): ?>
                <input type="hidden" name="args[<?= Html::encode($key) ?>]" value="<?= Html::encode((string) $value) ?>">
            <?php endif; ?>
        <?php endforeach; ?>

        <ul class="space-y-4 mb-8">
            <?php foreach ($entries as $entry): ?>
                <li class="bg-white rounded-xl border border-slate-200 p-5">
                    <label class="flex items-start gap-3">
                        <input type="checkbox"
                               name="selected[]"
                               value="<?= Html::encode($entry['path']) ?>"
                               <?= $entry['status'] === 'unchanged' ? 'disabled' : 'checked' ?>
                               class="mt-1">
                        <div>
                            <span class="font-mono text-xs text-sky-700"><?= Html::encode($entry['path']) ?></span>
                            <span class="text-[10px] uppercase ml-2 px-2 py-0.5 rounded-full
                                         <?= $entry['status'] === 'new' ? 'bg-emerald-100 text-emerald-700'
                                          : ($entry['status'] === 'overwrite' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500') ?>">
                                <?= Html::encode($entry['status']) ?>
                            </span>
                            <?php if (($entry['hunks'] ?? '') !== ''): ?>
                                <pre class="mt-2 text-[11px] font-mono leading-5 bg-slate-50 border border-slate-200 rounded-md p-2 max-h-64 overflow-y-auto"><?php
                                    foreach (explode("\n", (string) $entry['hunks']) as $diffLine) {
                                        $color = str_starts_with($diffLine, '+') ? 'text-emerald-700'
                                            : (str_starts_with($diffLine, '-') ? 'text-red-600' : 'text-slate-500');
                                        echo '<span class="' . $color . '">' . Html::encode($diffLine) . '</span>' . "\n";
                                    }
                                ?></pre>
                            <?php endif; ?>
                        </div>
                    </label>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="flex gap-3">
            <button type="submit"
                    class="rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500">選択したファイルを適用</button>
            <a href="/soyokaze" class="text-sm text-slate-500 hover:text-slate-800 leading-[2.6rem]">← 戻る</a>
        </div>
    </form>
</div>

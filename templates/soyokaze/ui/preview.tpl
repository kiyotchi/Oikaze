<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI preview page (M88: standalone document, Tailwind v4 browser build).
 * @var string $generator
 * @var list<array{path: string, status: string, diff: array{addedCount: int, changed: list<array{line: int, old: string, new: string}>}, hunks: string}}> $entries
 * @var array<string, mixed> $args
 * @var string $csrf
 */
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Soyokaze — preview: <?= \htmlspecialchars($generator, \ENT_QUOTES, 'UTF-8') ?></title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,620&family=IBM+Plex+Mono:wght@400;500;600&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap" rel="stylesheet">
<style>
    :root{
        --ink:#232946; --ink-soft:#4b5163; --paper:#F7F5EF; --card:#FDFCF9;
        --line:rgba(35,41,70,.14); --line-soft:rgba(35,41,70,.07);
        --ver:#E24E1B; --add:#0F8A5F; --del:#C13515;
    }
    body{
        background-color:var(--paper);
        background-image:
            linear-gradient(var(--line-soft) 1px, transparent 1px),
            linear-gradient(90deg, var(--line-soft) 1px, transparent 1px),
            linear-gradient(var(--line) 1px, transparent 1px),
            linear-gradient(90deg, var(--line) 1px, transparent 1px);
        background-size:24px 24px, 24px 24px, 120px 120px, 120px 120px;
        font-family:'Zen Kaku Gothic New', system-ui, sans-serif;
        color:var(--ink);
    }
    .mono{font-family:'IBM Plex Mono', ui-monospace, monospace;}
    .display{font-family:'Fraunces', 'Zen Kaku Gothic New', serif;}
    @keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
    .reveal{animation:rise .55s cubic-bezier(.2,.7,.2,1) both;animation-delay:calc(var(--i,0)*70ms);}
    .crop::before,.crop::after{content:'';position:absolute;width:14px;height:14px;}
    .crop-tl::before{top:-1px;left:-1px;border-top:2px solid var(--ink);border-left:2px solid var(--ink);opacity:.55;}
    .crop-br::after{bottom:-1px;right:-1px;border-bottom:2px solid var(--ink);border-right:2px solid var(--ink);opacity:.55;}
    .file{transition:transform .2s, box-shadow .2s, border-color .2s;}
    .file:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(35,41,70,.08);}
    .diff del{color:var(--del);} .diff ins{color:var(--add);text-decoration:none;}
    .diff .add{color:var(--add);} .diff .del{color:var(--del);}
    input[type=checkbox]{accent-color:var(--ver);width:1.05rem;height:1.05rem;}
    input:focus-visible{outline:2px solid var(--ver);outline-offset:1px;}
    .st-new{background:#DEF0E7;color:var(--add);}
    .st-overwrite{background:var(--ver);color:#fff;}
    .st-unchanged{background:rgba(35,41,70,.08);color:var(--ink-soft);}
</style>
</head>
<body class="min-h-screen antialiased flex flex-col">

<header class="border-b border-[var(--ink)]/15 bg-[var(--card)]/80 backdrop-blur sticky top-0 z-10">
    <div class="max-w-4xl mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-baseline gap-3">
            <a href="/soyokaze" class="display italic text-2xl leading-none hover:text-[var(--ver)] transition-colors">Soyokaze</a>
            <span class="mono text-[11px] tracking-[0.2em] text-[var(--ink-soft)] uppercase">/&nbsp;preview</span>
        </div>
        <div class="mono text-[11px] text-[var(--ink-soft)] flex items-center gap-2">
            <span class="inline-block w-2 h-2 bg-[var(--ver)]"></span>
            <span>DRY&nbsp;RUN</span>
        </div>
    </div>
</header>

<main class="max-w-4xl mx-auto px-6 py-12 w-full">
    <section class="reveal" style="--i:0">
        <p class="mono text-[11px] tracking-[0.25em] text-[var(--ink-soft)] uppercase mb-3">Dry&nbsp;run&nbsp;/&nbsp;no&nbsp;writes</p>
        <h1 class="display italic text-3xl leading-tight mb-1"><?= Html::encode($generator) ?> <span class="text-xl not-italic font-medium">プレビュー</span></h1>
        <p class="text-[15px] text-[var(--ink-soft)]">生成先の差分プレビュー。<span class="mono text-[13px] text-[var(--ink)]">apply</span> ではチェックしたファイルのみ書き込まれます。</p>
    </section>

    <form method="post" action="/soyokaze/apply/<?= Html::encode($generator) ?>" class="mt-8">
        <?= \Oikaze\Web\Html::csrfField($csrf) ?>

        <?php foreach ($args as $key => $value): ?>
            <?php if (is_scalar($value)): ?>
                <input type="hidden" name="args[<?= Html::encode($key) ?>]" value="<?= Html::encode((string) $value) ?>">
            <?php endif; ?>
        <?php endforeach; ?>

        <p class="mono text-[11px] text-[var(--ink-soft)] mb-3">
            <span id="sel-count"><?= count(array_filter($entries, static fn ($e): bool => $e['status'] !== 'unchanged')) ?></span>&nbsp;SELECTED
            ·&nbsp;<span><?= count($entries) ?>&nbsp;FILES</span>
        </p>

        <ul class="space-y-3" id="file-list">
            <?php $i = 1; foreach ($entries as $entry): ?>
            <li class="file relative crop crop-tl crop-br bg-[var(--card)] border border-[var(--ink)]/15 px-6 py-5 reveal" style="--i:<?= $i ?>">
                <label class="flex items-start gap-3.5 cursor-pointer">
                    <input type="checkbox"
                           name="selected[]"
                           value="<?= Html::encode($entry['path']) ?>"
                           <?= $entry['status'] === 'unchanged' ? 'disabled' : 'checked' ?>
                           class="mt-1 js-sel">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="mono text-xs text-[var(--ink)] break-all"><?= Html::encode($entry['path']) ?></span>
                            <span class="mono text-[10px] uppercase tracking-wider px-2 py-0.5
                                         <?= $entry['status'] === 'new' ? 'st-new' : ($entry['status'] === 'overwrite' ? 'st-overwrite' : 'st-unchanged') ?>">
                                <?= Html::encode($entry['status']) ?>
                            </span>
                        </div>
                        <?php if (($entry['hunks'] ?? '') !== ''): ?>
                            <pre class="diff mono mt-3 text-[12px] leading-5 bg-[var(--paper)] border border-[var(--line)] p-3 max-h-72 overflow-y-auto"><?php
                                foreach (explode("\n", (string) $entry['hunks']) as $diffLine) {
                                    $class = str_starts_with($diffLine, '+') ? 'add'
                                        : (str_starts_with($diffLine, '-') ? 'del' : 'opacity-70');
                                    echo '<span class="' . $class . '">' . Html::encode($diffLine) . '</span>' . "\n";
                                }
                            ?></pre>
                        <?php endif; ?>
                    </div>
                </label>
            </li>
            <?php $i++; endforeach; ?>
        </ul>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 mt-8 pt-5 border-t border-dashed border-[var(--ink)]/25">
            <button type="submit"
                    class="mono text-[13px] tracking-widest px-7 py-2.5 bg-[var(--ink)] text-[var(--paper)] transition-colors hover:bg-[var(--ver)] active:translate-y-px">
                APPLY&nbsp;SELECTED&nbsp;→
            </button>
            <a href="/soyokaze" class="mono text-[12px] text-[var(--ink-soft)] hover:text-[var(--ink)] ml-auto">←&nbsp;INDEX</a>
        </div>
    </form>
</main>

<footer class="mt-auto border-t border-dashed border-[var(--ink)]/25">
    <div class="max-w-4xl mx-auto px-6 h-12 mono text-[11px] text-[var(--ink-soft)] flex items-center justify-between">
        <span>SOYOKAZE&nbsp;·&nbsp;WRITE-after-preview</span>
        <span id="stamp">dev</span>
    </div>
</footer>

<script>
    const count = document.getElementById('sel-count');
    document.querySelectorAll('.js-sel').forEach(function (cb) {
        cb.addEventListener('change', function () {
            count.textContent = String(document.querySelectorAll('.js-sel:checked').length);
        });
    });
</script>
</body>
</html>

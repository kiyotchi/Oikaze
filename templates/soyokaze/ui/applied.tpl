<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI apply result page (M92).
 * @var string $generator
 * @var list<string> $writtenPaths
 * @var int $written
 */
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Soyokaze — applied: <?= \htmlspecialchars($generator, \ENT_QUOTES, 'UTF-8') ?></title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,620&family=IBM+Plex+Mono:wght@400;500;600&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap" rel="stylesheet">
<style>
    :root{
        --ink:#232946; --ink-soft:#4b5163; --paper:#F7F5EF; --card:#FDFCF9;
        --line:rgba(35,41,70,.14); --line-soft:rgba(35,41,70,.07);
        --ver:#E24E1B; --add:#0F8A5F;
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
    input:focus-visible{outline:2px solid var(--ver);outline-offset:1px;}
</style>
</head>
<body class="min-h-screen antialiased flex flex-col">

<header class="border-b border-[var(--ink)]/15 bg-[var(--card)]/80 backdrop-blur sticky top-0 z-10">
    <div class="max-w-3xl mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-baseline gap-3">
            <a href="/soyokaze" class="display italic text-2xl leading-none hover:text-[var(--ver)] transition-colors">Soyokaze</a>
            <span class="mono text-[11px] tracking-[0.2em] text-[var(--ink-soft)] uppercase">/&nbsp;apply</span>
        </div>
        <div class="mono text-[11px] text-[var(--ink-soft)] flex items-center gap-2">
            <span class="inline-block w-2 h-2 bg-[var(--add)]"></span>
            <span>APPLIED</span>
        </div>
    </div>
</header>

<main class="max-w-3xl mx-auto px-6 py-12 w-full">
    <section class="reveal" style="--i:0">
        <p class="mono text-[11px] tracking-[0.25em] text-[var(--ink-soft)] uppercase mb-3">Applied&nbsp;/&nbsp;written&nbsp;to&nbsp;disk</p>
        <h1 class="display italic text-3xl leading-tight mb-1"><?= Html::encode($generator) ?> <span class="text-xl not-italic font-medium">適用完了</span></h1>
        <p class="text-[15px] text-[var(--ink-soft)]"><span class="mono text-[13px] text-[var(--ink)]"><?= (int) $written ?></span>&nbsp;件を書き込みました。</p>
    </section>

    <div class="crop crop-tl crop-br relative mt-8 border border-[var(--add)]/40 bg-[var(--card)] px-7 py-6 reveal" style="--i:1">
        <ul class="space-y-2">
<?php foreach ($writtenPaths as $path): ?>
            <li class="mono text-xs text-[var(--ink)] flex items-center gap-2.5">
                <span class="text-[var(--add)]">+</span>
                <span class="break-all"><?= Html::encode($path) ?></span>
            </li>
<?php endforeach; ?>
        </ul>
    </div>

    <div class="mt-8 px-6 py-5 border border-dashed border-[var(--ink)]/30 reveal" style="--i:2">
        <p class="mono text-[11px] tracking-[0.2em] uppercase text-[var(--ink-soft)] mb-2">Next&nbsp;step</p>
        <p class="text-sm mb-3">生成クラスの autoload 反映:</p>
        <pre class="mono text-[13px] bg-[var(--card)] border border-[var(--line)] px-3 py-2 overflow-x-auto">composer dump-autoload</pre>
        <p class="mono text-[11px] text-[var(--ink-soft)] mt-2">Docker 環境では同一 vendor を共有しているため、ホストで 1 回で OK</p>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-3 mt-9 pt-5 border-t border-dashed border-[var(--ink)]/25">
        <a href="/soyokaze/form/<?= Html::encode($generator) ?>"
           class="mono text-[13px] tracking-widest px-7 py-2.5 bg-[var(--ink)] text-[var(--paper)] transition-colors hover:bg-[var(--ver)]">もう一度&nbsp;<?= Html::encode($generator) ?></a>
        <a href="/soyokaze" class="mono text-[12px] text-[var(--ink-soft)] hover:text-[var(--ink)] ml-auto">←&nbsp;INDEX</a>
    </div>
</main>

<footer class="mt-auto border-t border-dashed border-[var(--ink)]/25">
    <div class="max-w-3xl mx-auto px-6 h-12 mono text-[11px] text-[var(--ink-soft)] flex items-center justify-between">
        <span>SOYOKAZE&nbsp;·&nbsp;WRITTEN&nbsp;ONLY&nbsp;SELECTIONS</span>
        <span>&nbsp;</span>
    </div>
</footer>
</body>
</html>

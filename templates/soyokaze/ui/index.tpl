<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI generator index page (M88: standalone document, Tailwind v4 browser build).
 * @var list<string> $generators
 */
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Soyokaze — Code Generators</title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,620&family=IBM+Plex+Mono:wght@400;500;600&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap" rel="stylesheet">
<style>
    :root{
        --ink:#232946; --ink-soft:#4b5163; --paper:#F7F5EF; --card:#FDFCF9;
        --line:rgba(35,41,70,.14); --line-soft:rgba(35,41,70,.07);
        --ver:#E24E1B; --ver-soft:#F8E4DC;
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
    .crop::before,.crop::after{content:'';position:absolute;width:14px;height:14px;border-color:var(--ink);opacity:.55;}
    .crop-tl::before{top:-1px;left:-1px;border-top:2px solid var(--ink);border-left:2px solid var(--ink);}
    .crop-br::after{bottom:-1px;right:-1px;border-bottom:2px solid var(--ink);border-right:2px solid var(--ink);}
    @keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
    .reveal{animation:rise .55s cubic-bezier(.2,.7,.2,1) both;animation-delay:calc(var(--i,0)*70ms);}
    @keyframes sweep{from{transform:scaleX(0)}to{transform:scaleX(1)}}
    .g-card{transition:transform .25s cubic-bezier(.2,.7,.2,1), box-shadow .25s;}
    .g-card:hover{transform:translateY(-3px);}
    .g-card .bar{transform-origin:left;transform:scaleX(0);transition:transform .3s cubic-bezier(.2,.7,.2,1);}
    .g-card:hover .bar{animation:sweep .35s cubic-bezier(.2,.7,.2,1) forwards;}
    .g-card:hover .go{background:var(--ver);}
    input:focus-visible,textarea:focus-visible{outline:2px solid var(--ver);outline-offset:1px;}
</style>
</head>
<body class="min-h-screen antialiased">

<header class="border-b border-[var(--ink)]/15 bg-[var(--card)]/80 backdrop-blur sticky top-0 z-10">
    <div class="max-w-3xl mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-baseline gap-3">
            <span class="display italic text-2xl leading-none">Soyokaze</span>
            <span class="mono text-[11px] tracking-[0.2em] text-[var(--ink-soft)] uppercase">Generator&nbsp;UI</span>
        </div>
        <div class="mono text-[11px] text-[var(--ink-soft)] flex items-center gap-2">
            <span class="inline-block w-2 h-2 bg-[var(--ver)]"></span>
            <span>DEV&nbsp;/&nbsp;GENERATE</span>
        </div>
    </div>
</header>

<main class="max-w-3xl mx-auto px-6 py-12">
    <section class="relative reveal" style="--i:0">
        <div class="crop crop-tl crop-br relative border border-[var(--ink)]/20 bg-[var(--card)] px-7 py-7">
            <p class="mono text-[11px] tracking-[0.25em] text-[var(--ink-soft)] uppercase mb-3">Index&nbsp;/&nbsp;Code&nbsp;Generators</p>
            <h1 class="text-3xl font-bold leading-tight mb-1">ジェネレータ一覧</h1>
            <p class="text-[15px] text-[var(--ink-soft)]">選ぶ → オプション → <span class="mono text-[13px]">preview</span>(差分プレビュー) → <span class="mono text-[13px]">apply</span>(選択適用)。</p>
            <div class="mono text-[11px] text-[var(--ink-soft)] mt-4 pt-3 border-t border-dashed border-[var(--ink)]/25">
                <?= count($generators) ?>&nbsp;GENERATORS&nbsp;・&nbsp;write-only-after-preview
            </div>
        </div>
    </section>

    <ul class="mt-8 space-y-3">
<?php $i = 1; foreach ($generators as $generator): ?>
        <li class="reveal" style="--i:<?= $i ?>">
            <a href="/soyokaze/form/<?= Html::encode($generator) ?>"
               class="g-card relative block bg-[var(--card)] border border-[var(--ink)]/15 px-6 py-5">
                <span class="bar absolute left-0 top-0 bottom-0 w-1 bg-[var(--ver)]"></span>
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-baseline gap-4 min-w-0">
                        <span class="mono text-xs text-[var(--ink-soft)]"><?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?></span>
                        <span class="mono font-semibold text-[15px] text-[var(--ink)] truncate"><?= Html::encode($generator) ?></span>
                    </div>
                    <span class="go mono text-[12px] px-4 py-1.5 bg-[var(--ink)] text-[var(--paper)] tracking-widest transition-colors">OPEN&nbsp;→</span>
                </div>
            </a>
        </li>
<?php $i++; endforeach; ?>
    </ul>

    <footer class="mono text-[11px] text-[var(--ink-soft)] mt-12 flex items-center gap-3">
        <span class="flex-1 border-t border-dashed border-[var(--ink)]/30"></span>
        <span>SOYOKAZE&nbsp;·&nbsp;GII&nbsp;EQUIV</span>
        <span class="flex-1 border-t border-dashed border-[var(--ink)]/30"></span>
    </footer>
</main>
</body>
</html>

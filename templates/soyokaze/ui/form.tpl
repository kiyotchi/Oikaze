<?php
use \Oikaze\Web\Html;
// @generated Oikaze — safe to regenerate
/**
 * Soyokaze UI generator option form (M88: standalone document, Tailwind v4 browser build).
 * @var string $generator
 * @var list<array{name: string, label: string, value: string, type: string}> $fields
 * @var string $csrf
 */
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Soyokaze — <?= \htmlspecialchars($generator, \ENT_QUOTES, 'UTF-8') ?></title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,620&family=IBM+Plex+Mono:wght@400;500;600&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap" rel="stylesheet">
<style>
    :root{
        --ink:#232946; --ink-soft:#4b5163; --paper:#F7F5EF; --card:#FDFCF9;
        --line:rgba(35,41,70,.14); --line-soft:rgba(35,41,70,.07);
        --ver:#E24E1B;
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
    .crop::before,.crop::after{content:'';position:absolute;width:14px;height:14px;}
    .crop-tl::before{top:-1px;left:-1px;border-top:2px solid var(--ink);border-left:2px solid var(--ink);opacity:.55;}
    .crop-br::after{bottom:-1px;right:-1px;border-bottom:2px solid var(--ink);border-right:2px solid var(--ink);opacity:.55;}
    @keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
    .reveal{animation:rise .55s cubic-bezier(.2,.7,.2,1) both;animation-delay:calc(var(--i,0)*70ms);}
    .field{transition:border-color .2s;}
    .field:focus-within .flabel{color:var(--ver);}
    input[type=text]{background:transparent;border:0;border-bottom:1.5px solid var(--line);
        padding:.65rem 2px;font-size:14px;width:100%;transition:border-color .2s;}
    input[type=text]:focus{border-color:var(--ver);outline:none;}
    textarea{background:var(--card);border:1.5px solid var(--line);width:100%;
        padding:.7rem .8rem;font-size:14px;transition:border-color .2s;}
    textarea:focus{border-color:var(--ver);outline:none;}
    input[type=checkbox]{accent-color:var(--ver);width:1.05rem;height:1.05rem;}
    select{appearance:none;background:transparent;border:0;border-bottom:1.5px solid var(--line);
        width:100%;padding:.55rem 1.6rem .35rem 0;font-family:'IBM Plex Mono', ui-monospace, monospace;
        font-size:14px;color:var(--ink);transition:border-color .2s;}
    select:focus{border-color:var(--ver);outline:none;}
    input:focus-visible,textarea:focus-visible,select:focus-visible{outline:2px solid var(--ver);outline-offset:1px;}
</style>
</head>
<body class="min-h-screen antialiased">

<header class="border-b border-[var(--ink)]/15 bg-[var(--card)]/80 backdrop-blur sticky top-0 z-10">
    <div class="max-w-2xl mx-auto px-6 h-16 flex items-center justify-between">
        <a href="/soyokaze" class="flex items-baseline gap-3 group">
            <span class="display italic text-2xl leading-none group-hover:text-[var(--ver)] transition-colors">Soyokaze</span>
            <span class="mono text-[11px] tracking-[0.2em] text-[var(--ink-soft)] uppercase">/&nbsp;form</span>
        </a>
        <div class="mono text-[11px] text-[var(--ink-soft)] flex items-center gap-2">
            <span class="inline-block w-2 h-2 bg-[var(--ver)]"></span>
            <span>PATTERN&nbsp;SET</span>
        </div>
    </div>
</header>

<main class="max-w-2xl mx-auto px-6 py-12">
    <section class="reveal" style="--i:0">
        <p class="mono text-[11px] tracking-[0.25em] text-[var(--ink-soft)] uppercase mb-3">Generator&nbsp;/&nbsp;02</p>
        <h1 class="display italic text-3xl leading-tight mb-1"><?= Html::encode($generator) ?></h1>
        <p class="text-[15px] text-[var(--ink-soft)]">オプションを入力してプレビューします(書き込みはまだ行われません)。</p>
    </section>

    <form method="post" action="/soyokaze/preview/<?= Html::encode($generator) ?>"
          class="crop crop-tl crop-br relative mt-8 border border-[var(--ink)]/20 bg-[var(--card)] px-7 py-7 reveal" style="--i:1">
        <?= \Oikaze\Web\Html::csrfField($csrf) ?>
        <div class="space-y-6">
<?php $i = 1; foreach ($fields as $field): ?>
            <div class="field reveal" style="--i:<?= $i + 1 ?>">
                <span class="flabel mono block text-[11px] tracking-[0.18em] uppercase text-[var(--ink-soft)] mb-1.5 transition-colors">
                    <?= Html::encode($field['label']) ?>
                </span>
<?php if ($field['type'] === 'checkbox'): ?>
                <label class="inline-flex items-center gap-2.5 text-sm pt-1">
                    <input type="checkbox" name="args[<?= Html::encode($field['name']) ?>]" value="1"
                           <?= $field['value'] !== '' ? 'checked' : '' ?>>
                    <span><?= Html::encode($field['name']) ?><span class="mono text-[10px] text-[var(--ink-soft)]">&nbsp;/&nbsp;=1</span></span>
                </label>
<?php elseif ($field['type'] === 'select'): ?>
                <div class="relative">
                    <select name="args[<?= Html::encode($field['name']) ?>]">
<?php foreach ($field['options'] as $option): ?>
                        <option value="<?= Html::encode($option) ?>"><?= Html::encode($option) ?></option>
<?php endforeach; ?>
                    </select>
                    <span class="pointer-events-none absolute right-1 top-1 text-[11px] text-[var(--ink-soft)]">▾</span>
                    <p class="mono text-[10px] text-[var(--ink-soft)] mt-1.5">DB&nbsp;のテーブル一覧から選択(<?= count($field['options']) ?>&nbsp;tables)</p>
                </div>
<?php elseif ($field['type'] === 'textarea'): ?>
                <textarea name="args[<?= Html::encode($field['name']) ?>]" rows="3"
                          placeholder="index, view, create"><?= Html::encode($field['value']) ?></textarea>
<?php else: ?>
                <input type="text" name="args[<?= Html::encode($field['name']) ?>]" value="<?= Html::encode($field['value']) ?>">
<?php endif; ?>
            </div>
<?php $i++; endforeach; ?>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 mt-9 pt-5 border-t border-dashed border-[var(--ink)]/25">
            <button type="submit"
                    class="mono text-[13px] tracking-widest px-7 py-2.5 bg-[var(--ink)] text-[var(--paper)] transition-colors hover:bg-[var(--ver)] active:translate-y-px">
                PREVIEW&nbsp;→
            </button>
            <a href="/soyokaze" class="mono text-[12px] text-[var(--ink-soft)] hover:text-[var(--ink)] ml-auto">←&nbsp;INDEX</a>
        </div>
    </form>
</main>
</body>
</html>

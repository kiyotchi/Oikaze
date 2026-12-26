<?php
// @generated Oikaze — safe to regenerate
/**
 * @var string $content
 * @var \Oikaze\View\View $view
 * @var \Oikaze\Auth\User $user
 * @var array<string, string> $flash
 * @var array<int|string, string|null> $breadcrumbs M101(コントローラーが設定・無指定なら空)
 * @var array<string, mixed> $params
 */
use Oikaze\Helpers\Html;
use Oikaze\View\Breadcrumbs;

$view->registerAsset(\%NS%\assets\AppAsset::class);
?>
<!doctype html>
<html lang="<?= htmlspecialchars(\Oikaze\Base\I18N::locale(), ENT_QUOTES) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
        .brand::after{content:'';display:inline-block;width:6px;height:6px;background:var(--ver);margin-left:6px;vertical-align:middle;}
        .crop::before,.crop::after{content:'';position:absolute;width:14px;height:14px;border-color:var(--ink);opacity:.5;}
        .crop-tl::before{top:-1px;left:-1px;border-top:2px solid var(--ink);border-left:2px solid var(--ink);}
        .crop-br::after{bottom:-1px;right:-1px;border-bottom:2px solid var(--ink);border-right:2px solid var(--ink);}
        @keyframes rise{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        .reveal{animation:rise .5s cubic-bezier(.2,.7,.2,1) both;animation-delay:calc(var(--i,0)*60ms);}
        .panel{transition:box-shadow .25s;}
        .panel:hover{box-shadow:0 8px 24px rgba(35,41,70,.08);}
        input:focus-visible,textarea:focus-visible,select:focus-visible{outline:2px solid var(--ver);outline-offset:1px;}
    </style>
</head>
<body class="flex flex-col min-h-screen antialiased">

    <header class="border-b border-[var(--ink)]/15 bg-[var(--card)]/85 backdrop-blur sticky top-0 z-20">
        <nav class="max-w-4xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-baseline gap-4">
                <a href="/" class="brand display italic text-xl leading-none"><?= Html::encode(\Oikaze\Base\I18N::appName()) ?></a>
            </div>
            <div class="flex items-center gap-5 text-sm">
                <a href="/" class="mono text-[12px] tracking-wider text-[var(--ink-soft)] hover:text-[var(--ver)] transition-colors">HOME</a>
                <span class="flex-1"></span>
                <?php if ($user->isGuest()): ?>
                    <a href="/auth/login" class="mono text-[12px] tracking-wider px-4 py-1.5 border border-[var(--ink)]/30 hover:border-[var(--ver)] hover:text-[var(--ver)] transition-colors">SIGN&nbsp;IN</a>
                <?php else: ?>
                    <span class="mono text-[11px] text-[var(--ink-soft)]"><?= Html::encode((string) $user->getIdentity()?->name) ?></span>
                    <a href="/auth/logout" class="mono text-[12px] text-[var(--ink-soft)] hover:text-[var(--ver)] transition-colors">SIGN&nbsp;OUT</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-6 py-10">
        <?php if (($breadcrumbs ?? []) !== []): ?>
            <p class="mono text-[11px] tracking-[0.2em] uppercase text-[var(--ink-soft)] mb-1.5">
                <a href="/" class="hover:text-[var(--ver)] transition-colors">/</a><?php
                $prev = '/';
                $lastKey = array_key_last($breadcrumbs);
                foreach (($breadcrumbs ?? []) as $bLabel => $bUrl) {
                    $isLast = $bLabel === $lastKey;
                    if (is_string($bUrl) && $bUrl !== '' && !$isLast) {
                        $prev = $bUrl;
                        echo '&nbsp;/&nbsp;<a href="' . htmlspecialchars($bUrl, ENT_QUOTES) . '" class="hover:text-[var(--ver)] transition-colors">' . htmlspecialchars((string) $bLabel, ENT_QUOTES) . '</a>';
                    } elseif ($isLast) {
                        echo '&nbsp;/&nbsp;<span class="text-[var(--ink)] font-medium">' . htmlspecialchars((string) $bLabel, ENT_QUOTES) . '</span>';
                    }
                } ?>
            </p>
        <?php endif; ?>
        <?php foreach (($flash ?? []) as $flashKey => $flashItems): ?>
            <?php foreach ((array) $flashItems as $flashItem): ?>
                <div class="mb-5 border-l-2 pl-4 py-2.5 text-sm
                    <?= $flashKey === 'success' ? 'border-[var(--add)] bg-emerald-50/70 text-emerald-800'
                        : ($flashKey === 'error' ? 'border-[var(--ver)] bg-red-50/70 text-red-800'
                        : ($flashKey === 'warning' ? 'border-amber-500 bg-amber-50/70 text-amber-800'
                        : 'border-sky-500 bg-sky-50/70 text-sky-800')) ?>">
                    <?= Html::encode((string) $flashItem) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <footer class="border-t border-dashed border-[var(--ink)]/25">
        <div class="max-w-4xl mx-auto px-6 h-14 flex items-center justify-between mono text-[11px] text-[var(--ink-soft)]">
            <span class="display italic text-sm normal-case"><?= Html::encode(\Oikaze\Base\I18N::appName()) ?></span>
            <span>powered&nbsp;by&nbsp;OIKAZE</span>
        </div>
    </footer>
</body>
</html>

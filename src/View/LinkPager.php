<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Data\Pagination;
use Oikaze\Web\Html;

/**
 * Pagination link widget (M24).
 *
 *   <?= LinkPager::widget($pagination, '/messages') ?>
 */
final class LinkPager
{
    /**
     * @param array<string, mixed> $options prevLabel, nextLabel, showPrevNext, class, linkClass, activeClass
     */
    public static function widget(Pagination $pagination, string $baseUrl = '', array $options = []): string
    {
        if ($pagination->pageCount() <= 1) {
            return '';
        }

        $prevLabel = is_string($options['prevLabel'] ?? null) ? $options['prevLabel'] : '‹';
        $nextLabel = is_string($options['nextLabel'] ?? null) ? $options['nextLabel'] : '›';
        $showPrevNext = (bool) ($options['showPrevNext'] ?? true);
        $class = is_string($options['class'] ?? null) ? $options['class'] : 'flex items-center gap-1 mt-4 text-xs';
        $linkClass = is_string($options['linkClass'] ?? null)
            ? $options['linkClass']
            : 'inline-block min-w-7 text-center py-1 px-1.5 rounded-md border bg-white text-slate-600 border-slate-200 hover:bg-slate-100';
        $activeClass = is_string($options['activeClass'] ?? null)
            ? $options['activeClass']
            : 'inline-block min-w-7 text-center py-1 px-1.5 rounded-md border bg-sky-600 text-white border-sky-600';

        $links = $pagination->links($baseUrl);
        $html = '<nav aria-label="Pagination" class="' . Html::encode($class) . '">' . "\n";

        if ($showPrevNext && $pagination->page > 1) {
            $prevUrl = $links[$pagination->page - 2][1] ?? $baseUrl;
            $html .= '    ' . Html::a(Html::encode($prevLabel), $prevUrl, ['class' => $linkClass, 'rel' => 'prev']) . "\n";
        }

        foreach ($links as [$page, $href]) {
            if ($page === $pagination->page) {
                $html .= '    <span class="' . Html::encode($activeClass) . '" aria-current="page">' . $page . '</span>' . "\n";
            } else {
                $html .= '    ' . Html::a((string) $page, $href, ['class' => $linkClass]) . "\n";
            }
        }

        if ($showPrevNext && $pagination->page < $pagination->pageCount()) {
            $nextUrl = $links[$pagination->page][1] ?? $baseUrl;
            $html .= '    ' . Html::a(Html::encode($nextLabel), $nextUrl, ['class' => $linkClass, 'rel' => 'next']) . "\n";
        }

        return $html . "</nav>\n";
    }
}

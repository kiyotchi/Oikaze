<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Data\Pagination;
use Oikaze\Web\Html;

/**
 * Simple list/card renderer with optional pagination (M24).
 *
 *   <?= ListView::widget($items, fn ($item) => '<div class="card">' . Html::encode($item->title) . '</div>', $pagination, '/items') ?>
 */
final class ListView
{
    /**
     * @param array<int|string, mixed> $items
     * @param callable(mixed, int|string): string $itemView returns HTML for one item
     * @param array<string, mixed> $options class, emptyText, emptyClass
     */
    public static function widget(
        array $items,
        callable $itemView,
        ?Pagination $pagination = null,
        string $baseUrl = '',
        array $options = [],
    ): string {
        $class = is_string($options['class'] ?? null) ? $options['class'] : 'space-y-3';
        $emptyText = is_string($options['emptyText'] ?? null) ? $options['emptyText'] : '該当するデータがありません。';
        $emptyClass = is_string($options['emptyClass'] ?? null)
            ? $options['emptyClass']
            : 'bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500';

        if ($items === []) {
            return '<div class="listview"><p class="' . Html::encode($emptyClass) . '">'
                . Html::encode($emptyText) . '</p></div>' . "\n";
        }

        $html = '<div class="listview ' . Html::encode($class) . '">' . "\n";
        foreach ($items as $key => $item) {
            $html .= (string) $itemView($item, $key) . "\n";
        }
        $html .= '</div>' . "\n";

        if ($pagination !== null) {
            $html .= LinkPager::widget($pagination, $baseUrl);
        }

        return $html;
    }
}

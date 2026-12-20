<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\Data\ModelSearchFilter;
use Oikaze\Db\ActiveRecord;
use Oikaze\Web\Html;

/**
 * Tailwind-rendered grid table: sortable headers (links via Sort), a one-row
 * filter form, data rows and a pager. Stateless render-only widget — all
 * state lives in Sort / Pagination / the SearchModel, so apps can build their
 * own markup and still reuse them.
 *
 * Column config (plain arrays, extension point):
 *   ['attribute' => 'name']
 *   ['attribute' => 'body', 'filter' => 'text']
 *   ['attribute' => 'created_at', 'format' => 'datetime', 'filter' => 'date-range']
 *   ['attribute' => 'status', 'filter' => 'select', 'filterItems' => [...]]
 *   ['label' => '本文抜粋', 'value' => fn($item) => mb_substr((string) $item->body, 0, 20)]
 *   ['class' => 'actions']   // 表示 / 編集 / 削除
 */
final class GridView
{
    /**
     * @param list<\Oikaze\Db\ActiveRecord> $items
     * @param list<array<string, mixed>> $columns
     * @param array<string, mixed> $options csrf / perPage 等のwidgetオプション
     */
    public static function widget(
        array $items,
        array $columns,
        Sort $sort,
        Pagination $pagination,
        ?ActiveRecord $filterModel = null,
        string $baseUrl = '',
        array $options = [],
    ): string {
        $csrf = (string) ($options['csrf'] ?? '');
        $formName = $filterModel !== null
            ? substr($filterModel::class, (int) strrpos($filterModel::class, '\\') + 1)
            : '';

        $html = '<div class="gridview" data-grid="' . Html::encode($baseUrl) . '">' . "\n";
        $html .= '<p class="text-xs text-slate-500 mb-2">全 ' . (int) $pagination->total
            . ' 件（' . $pagination->page . ' / ' . $pagination->pageCount() . ' ページ）</p>' . "\n";

        $html .= $filterModel !== null ? '<form method="get" action="' . Html::encode($baseUrl) . '" class="mb-0">' . "\n" : '';

        $html .= self::beginTable();
        $html .= self::headers($columns, $sort, $baseUrl);
        $html .= self::filters($columns, $filterModel, $formName);
        $html .= self::body($items, $columns, $csrf, $baseUrl);
        $html .= self::endTable();

        if ($filterModel !== null) {
            $html .= '<div class="flex items-center gap-3 mt-3">'
                . Html::button('検索', ['class' => 'rounded-lg bg-slate-800 px-4 py-1.5 text-xs text-white hover:bg-slate-700'])
                . '<a href="' . Html::encode($baseUrl) . '" class="text-xs text-slate-500 hover:text-slate-800">クリア</a>'
                . '</form></div>' . "\n";
        }

        $html .= self::pager($pagination, $baseUrl);

        return $html . "</div>\n";
    }

    private static function beginTable(): string
    {
        return '<div class="overflow-x-auto bg-white rounded-xl border border-slate-200">'
            . '<table class="w-full text-sm">' . "\n";
    }

    private static function endTable(): string
    {
        return "</table></div>\n";
    }

    /** @param list<array<string, mixed>> $columns */
    private static function headers(array $columns, Sort $sort, string $baseUrl): string
    {
        $head = '<thead><tr class="border-b border-slate-200 bg-slate-50">' . "\n";

        foreach ($columns as $column) {
            $class = (string) ($column['class'] ?? '');
            $label = self::label($column);

            if ($class === 'actions') {
                $head .= '<th class="px-3 py-2 text-right text-xs font-semibold text-slate-500 w-40">操作</th>' . "\n";

                continue;
            }
            if (!isset($column['attribute']) || !is_string($column['attribute'])) {
                $head .= '<th class="px-3 py-2 text-left text-xs font-semibold text-slate-500" colspan="1">' . Html::encode($label) . '</th>' . "\n";

                continue;
            }

            $attribute = (string) $column['attribute'];
            $sortable = in_array($attribute, $sort->attributes, true);

            $head .= '<th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">';
            if ($sortable) {
                $head .= '<a href="' . Html::encode($sort->link($attribute, $baseUrl))
                    . '" class="hover:text-sky-700 inline-flex items-center gap-0.5">'
                    . '<span>' . Html::encode($label) . '</span>'
                    . '<span class="text-[10px] text-sky-600">' . Html::encode($sort->indicator($attribute)) . '</span>'
                    . '</a>';
            } else {
                $head .= Html::encode($label);
            }
            $head .= '</th>' . "\n";
        }

        return $head . "</tr>\n</thead>\n";
    }

    /** @param list<array<string, mixed>> $columns */
    private static function filters(array $columns, ?ActiveRecord $filterModel, string $formName): string
    {
        if ($filterModel === null) {
            return '';
        }

        $row = '<tr class="border-b border-slate-100 bg-slate-50/50">' . "\n";
        $inputClass = 'border border-slate-300 rounded-md px-2 py-1 text-xs w-full';

        foreach ($columns as $column) {
            if ((string) ($column['class'] ?? '') === 'actions') {
                $row .= '<td class="px-3 py-2"></td>' . "\n";

                continue;
            }

            $attribute = $column['attribute'] ?? null;
            if (!is_string($attribute)) {
                $row .= '<td class="px-3 py-2"></td>' . "\n";

                continue;
            }

            $filter = (string) ($column['filter'] ?? 'text');
            $name = $formName . '[' . $attribute . ']';

            if ($filter === 'false') {
                $row .= '<td class="px-3 py-2"></td>' . "\n";

                continue;
            }

            if ($filter === 'select') {
                $items = is_array($column['filterItems'] ?? null) ? array_merge(['' => '--'], $column['filterItems']) : ['' => '--'];
                $selected = (string) $filterModel->getAttributeValue($attribute);
                $row .= '<td class="px-3 py-2">' . Html::select($name, $items, [$selected], ['class' => $inputClass]) . '</td>' . "\n";

                continue;
            }

            if ($filter === 'date-range') {
                $from = ModelSearchFilter::rangeValue($filterModel, $attribute . '_from');
                $to = ModelSearchFilter::rangeValue($filterModel, $attribute . '_to');
                $row .= '<td class="px-3 py-2 flex gap-1">'
                    . '<input type="text" name="' . Html::encode($formName . '[' . $attribute . '_from]') . '" value="' . Html::encode((string) $from) . '" placeholder="from" class="' . $inputClass . '">'
                    . '<input type="text" name="' . Html::encode($formName . '[' . $attribute . '_to]') . '" value="' . Html::encode((string) $to) . '" placeholder="to" class="' . $inputClass . '">'
                    . '</td>' . "\n";

                continue;
            }

            if ($filter === 'number') {
                $row .= '<td class="px-3 py-2"><input type="number" name="' . Html::encode($name)
                    . '" value="' . Html::encode((string) $filterModel->getAttributeValue($attribute))
                    . '" class="' . $inputClass . '"></td>' . "\n";

                continue;
            }

            // text (default)
            $row .= '<td class="px-3 py-2"><input type="text" name="' . Html::encode($name)
                . '" value="' . Html::encode((string) $filterModel->getAttributeValue($attribute))
                . '" class="' . $inputClass . '"></td>' . "\n";
        }

        return $row . "</tr>\n";
    }

    /** @param list<ActiveRecord> $items */
    /**
     * @param list<\Oikaze\Db\ActiveRecord> $items
     * @param list<array<string, mixed>> $columns
     */
    private static function body(array $items, array $columns, string $csrf, string $baseUrl): string
    {
        if ($items === []) {
            return '<tbody><tr><td colspan="' . \count($columns)
                . '" class="px-3 py-10 text-center text-slate-400">該当するデータがありません。</td></tr></tbody>' . "\n";
        }

        $body = '<tbody>' . "\n";
        foreach ($items as $item) {
            $body .= '<tr class="border-b border-slate-100 hover:bg-slate-50">' . "\n";
            foreach ($columns as $column) {
                if ((string) ($column['class'] ?? '') === 'actions') {
                    $body .= self::actionsCell($item, $csrf, $baseUrl);

                    continue;
                }
                $body .= '<td class="px-3 py-2 text-slate-700">' . self::cell($item, $column) . '</td>' . "\n";
            }
            $body .= "</tr>\n";
        }

        return $body . "</tbody>\n";
    }

    /** @param array<string, mixed> $column */
    private static function cell(ActiveRecord $item, array $column): string
    {
        // relation 列: 親モデルの label 値（見つからなければ生 id）
        if (isset($column['relation']) && is_string($column['relation'])) {
            $related = $item?->{$column['relation']} ?? null;
            $labelAttr = is_string($column['relationLabel'] ?? null) ? $column['relationLabel'] : 'name';

            if ($related !== null && $related !== [] && !is_array($related)) {
                return Html::encode((string) $related->getAttributeValue($labelAttr));
            }

            return Html::encode(self::attributeValue($item, (string) ($column['attribute'] ?? '')));
        }

        $value = isset($column['value']) && is_callable($column['value'])
            ? (string) ($column['value'])($item)
            : self::attributeValue($item, (string) ($column['attribute'] ?? ''));

        return match ($column['format'] ?? 'text') {
            'boolean' => self::formatBoolean($value),
            'datetime' => str_replace(' ', '<br>', Html::encode((string) $value)),
            default => Html::encode($value),
        };
    }

    private static function attributeValue(ActiveRecord $item, string $attribute): string
    {
        if ($attribute === '') {
            return '';
        }

        return (string) $item->getAttributeValue($attribute);
    }

    private static function formatBoolean(string $value): string
    {
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true) ? 'はい' : 'いいえ';
    }

    private static function actionsCell(ActiveRecord $item, string $csrf, string $baseUrl): string
    {
        $id = (int) $item->getAttributeValue('id');
        $linkClass = 'text-sky-600 hover:underline text-xs';

        $cell = '<td class="px-3 py-2 text-right whitespace-nowrap">'
            . '<a href="' . Html::encode($baseUrl . '/view/' . $id) . '" class="' . $linkClass . '">表示</a> '
            . '<a href="' . Html::encode($baseUrl . '/edit/' . $id) . '" class="' . $linkClass . ' ml-1.5">編集</a>';

        if ($csrf !== '') {
            $cell .= ' <form method="post" action="' . Html::encode($baseUrl . '/delete') . '" class="inline ml-1.5">'
                . Html::csrfField($csrf)
                . '<input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="text-red-500 hover:text-red-700 text-xs">削除</button>'
                . '</form>';
        } else {
            $cell .= ' <a href="' . Html::encode($baseUrl . '/delete?id=' . $id)
                . '" class="text-red-500 hover:text-red-700 text-xs ml-1.5" data-confirm="削除しますか？">削除</a>';
        }

        return $cell . "</td>\n";
    }

    private static function pager(Pagination $pagination, string $baseUrl): string
    {
        if ($pagination->pageCount() <= 1) {
            return '';
        }

        $pager = '<div class="flex items-center gap-1 mt-4 text-xs">' . "\n";
        foreach ($pagination->links($baseUrl) as [$page, $href]) {
            $active = $page === $pagination->page;
            $class = $active
                ? 'bg-sky-600 text-white border-sky-600'
                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100';
            $pager .= '<a href="' . Html::encode($href)
                . '" class="inline-block w-7 text-center py-1 rounded-md border ' . $class . '">'
                . $page . '</a>' . "\n";
        }

        return $pager . '</div>' . "\n";
    }

    /** @param array<string, mixed> $column */
    private static function label(array $column): string
    {
        if (isset($column['label']) && is_string($column['label'])) {
            return $column['label'];
        }
        if (isset($column['attribute']) && is_string($column['attribute'])) {
            return $column['attribute'];
        }

        return (string) ($column['class'] ?? '');
    }
}

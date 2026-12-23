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
 *   ['label' => '中身', 'content' => fn($item) => '<b>' . Html::encode((string) $item->body) . '</b>'] // raw HTML(YII2 content 相当)
 *   ['class' => 'actions']   // 表示 / 編集 / 削除
 *
 * Cell-edit modal (M62, `document/27-grid-edit-plan.md`):
 *   ['attribute' => 'name', 'editOnGrid' => true]                            // text modal
 *   ['attribute' => 'status', 'editOnGrid' => true, 'editItems' => [...]]    // radio modal
 *   ['attribute' => 'is_public', 'editOnGrid' => true, 'format' => 'boolean'] // checkbox modal
 * Input kind resolution: 'editInput' explicit > format(boolean/date/datetime) >
 * filter(select → radio / number → number) > 'text'. radio/select/group-checkbox
 * require non-empty 'editItems' (or 'filterItems'); without them the column is
 * rendered as a normal cell. Editing needs `csrf` and the modal JS URL list
 * (`options['editJs']`, published through GridEditAsset/AssetManager).
 */
final class GridView
{
    /** @var list<string> cell-edit modal input kinds (M62) */
    private const EDIT_INPUT_KINDS = ['text', 'number', 'textarea', 'checkbox', 'radio', 'select', 'date', 'datetime'];

    /** @var list<string> choices-based kinds that require non-empty editItems/filterItems */
    private const EDIT_ITEM_KINDS = ['radio', 'select'];

    /**
     * @param list<\Oikaze\Db\ActiveRecord> $items
     * @param list<array<string, mixed>> $columns
     * @param array<string, mixed> $options csrf / perPage / editJs 等のwidgetオプション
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

        // 見出し/モーダルタイトルのラベル解決源: SearchModel(filterModel)は
        // モデルの attributeLabels() を継承するので、生成モデル(DB コメント由来の
        // ラベル)の見出しがそのまま使える。filterModel 無しは先頭 item から引く
        $labelSource = $filterModel ?? ($items[0] ?? null);

        $editSpecs = self::editSpecs($columns, $csrf !== '');
        $editable = $editSpecs !== [];
        $editJs = self::editJsUrls($options);

        $wrapAttributes = ['class' => 'gridview', 'data-grid' => $baseUrl];
        if ($editable) {
            $wrapAttributes['data-edit-action'] = $baseUrl . '/update';
            $wrapAttributes['data-edit-csrf'] = $csrf;
        }

        $html = '<div' . Html::attributes($wrapAttributes) . '>' . "\n";
        $html .= '<p class="text-xs text-slate-500 mb-2">全 ' . (int) $pagination->total
            . ' 件（' . $pagination->page . ' / ' . $pagination->pageCount() . ' ページ）</p>' . "\n";

        // フィルタ行の入力は form id="grid-search" の中。検索/クリアはテーブル直後の
        // 操作行に置くが、button は form= 属性で form id に関連付ける(テーブルの中に
        // 削除フォームをネストすると HTML として不正 — 内側 form タグはパーサが捨てて
        // 削除ボタンが外側 GET form に属する — ので、削除も form= 属性参照にする)。
        $html .= $filterModel !== null
            ? '<form id="grid-search" method="get" action="' . Html::encode($baseUrl) . '">' . "\n"
            : '';

        $html .= self::beginTable();
        $html .= self::headers($columns, $sort, $baseUrl, $labelSource);
        $html .= self::filters($columns, $filterModel, $formName);
        $html .= self::body($items, $columns, $csrf, $baseUrl, $editSpecs, $labelSource);
        $html .= self::endTable();

        $html .= $filterModel !== null ? "</form>\n" : '';

        $html .= '<div class="flex items-center gap-2 mt-3">' . "\n";
        if ($filterModel !== null) {
            $html .= Html::button('検索', ['class' => 'rounded-lg bg-slate-800 px-4 py-1.5 text-xs text-white hover:bg-slate-700', 'form' => 'grid-search'])
                . '<a href="' . Html::encode($baseUrl) . '" class="text-xs text-slate-500 hover:text-slate-800">クリア</a>';
        }
        $html .= "</div>\n";

        $html .= self::deleteForms($items, $csrf, $baseUrl);

        $html .= self::pager($pagination, $baseUrl);

        if ($editable) {
            foreach ($editJs as $jsUrl) {
                $html .= '<script type="module" src="' . Html::encode($jsUrl) . '"></script>' . "\n";
            }
        }

        return $html . "</div>\n";
    }

    /**
     * @param array<string, mixed> $options
     * @return list<string>
     */
    private static function editJsUrls(array $options): array
    {
        $urls = (array) ($options['editJs'] ?? []);
        $urls = array_map('strval', $urls);

        return array_values(array_filter($urls, static fn (string $url): bool => $url !== ''));
    }

    /**
     * Resolves the cell-edit spec per column index (M62).
     *
     * @param list<array<string, mixed>> $columns
     * @return array<int, array{attribute: string, kind: string, items: array<string, string>|null}>
     */
    private static function editSpecs(array $columns, bool $csrfAvailable): array
    {
        if (!$csrfAvailable) {
            return [];
        }

        $specs = [];
        foreach ($columns as $index => $column) {
            if (!is_array($column)) {
                continue;
            }
            $spec = self::editSpec($column);
            if ($spec !== null) {
                $specs[$index] = $spec;
            }
        }

        return $specs;
    }

    /**
     * Input-kind resolution for one column (null = render as a normal cell).
     *
     * @param array<string, mixed> $column
     * @return array{attribute: string, kind: string, items: array<string, string>|null}|null
     */
    private static function editSpec(array $column): ?array
    {
        if (!(bool) ($column['editOnGrid'] ?? false)) {
            return null;
        }
        $attribute = $column['attribute'] ?? null;
        if (!is_string($attribute) || $attribute === '' || str_contains($attribute, '.')) {
            // ドットパス列はリレーション先の値のためグリッド編集不可(M71)
            return null;
        }

        $format = is_string($column['format'] ?? null) ? (string) $column['format'] : 'text';
        $filter = is_string($column['filter'] ?? null) ? (string) $column['filter'] : '';
        $items = self::editItems($column);

        $explicit = $column['editInput'] ?? null;
        if (is_string($explicit) && in_array($explicit, self::EDIT_INPUT_KINDS, true)) {
            $kind = $explicit;
        } elseif ($format === 'boolean') {
            $kind = 'checkbox';
        } elseif ($format === 'date') {
            $kind = 'date';
        } elseif ($format === 'datetime') {
            $kind = 'datetime';
        } elseif ($filter === 'select') {
            $kind = 'radio';
        } elseif ($filter === 'number') {
            $kind = 'number';
        } else {
            $kind = 'text';
        }

        // radio / select always need choices; a grouped checkbox needs them; a
        // single boolean checkbox does not
        if (in_array($kind, self::EDIT_ITEM_KINDS, true) && $items === null) {
            return null;
        }
        if ($kind === 'checkbox' && $items === null && $format !== 'boolean') {
            return null;
        }

        /** @var array<string, string> $items */
        return ['attribute' => $attribute, 'kind' => $kind, 'items' => $items];
    }

    /**
     * Choice items: 'editItems' wins over 'filterItems'.
     *
     * @param array<string, mixed> $column
     * @return array<string, string>|null
     */
    private static function editItems(array $column): ?array
    {
        if (is_array($column['editItems'] ?? null) && (array) $column['editItems'] !== []) {
            /** @var array<array-key, mixed> $raw */
            $raw = $column['editItems'];

            return self::stringItems($raw);
        }
        if (is_array($column['filterItems'] ?? null) && (array) $column['filterItems'] !== []) {
            /** @var array<array-key, mixed> $raw */
            $raw = $column['filterItems'];

            return self::stringItems($raw);
        }

        return null;
    }

    /**
     * @param array<array-key, mixed> $raw
     * @return array<string, string>
     */
    private static function stringItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $value => $label) {
            $items[(string) $value] = (string) $label;
        }

        return $items;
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
    private static function headers(array $columns, Sort $sort, string $baseUrl, ?ActiveRecord $labelSource): string
    {
        $head = '<thead><tr class="border-b border-slate-200 bg-slate-50">' . "\n";

        foreach ($columns as $column) {
            $class = (string) ($column['class'] ?? '');
            $label = self::label($column, $labelSource);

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
            if (str_contains($attribute, '.')) {
                // ドットパス列は検索モデルの属性でないためフィルタなし(M71)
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
                // 配列和(`+`)で先頭に空選択肢を足す。array_merge は数値キーを
                // 切り直して選択肢の value とラベルを入れ替えてしまう
                // ('1' => はい / '0' => いいえ が 0=はい/1=いいえ になる)
                $items = is_array($column['filterItems'] ?? null) ? ['' => '--'] + $column['filterItems'] : ['' => '--'];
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

    /**
     * @param list<\Oikaze\Db\ActiveRecord> $items
     * @param list<array<string, mixed>> $columns
     * @param array<int, array{attribute: string, kind: string, items: array<string, string>|null}> $editSpecs
     */
    private static function body(array $items, array $columns, string $csrf, string $baseUrl, array $editSpecs = [], ?ActiveRecord $labelSource = null): string
    {
        if ($items === []) {
            return '<tbody><tr><td colspan="' . \count($columns)
                . '" class="px-3 py-10 text-center text-slate-400">該当するデータがありません。</td></tr></tbody>' . "\n";
        }

        $body = '<tbody>' . "\n";
        foreach ($items as $item) {
            $body .= '<tr class="border-b border-slate-100 hover:bg-slate-50">' . "\n";
            $index = 0;
            foreach ($columns as $column) {
                $spec = $editSpecs[$index] ?? null;
                $index++;
                if ((string) ($column['class'] ?? '') === 'actions') {
                    $body .= self::actionsCell($item, $csrf, $baseUrl);

                    continue;
                }
                $body .= self::dataCell($item, $column, $spec, $labelSource);
            }
            $body .= "</tr>\n";
        }

        return $body . "</tbody>\n";
    }

    /**
     * @param array<string, mixed> $column
     * @param array{attribute: string, kind: string, items: array<string, string>|null}|null $spec
     */
    private static function dataCell(ActiveRecord $item, array $column, ?array $spec, ?ActiveRecord $labelSource = null): string
    {
        if ($spec === null) {
            return '<td class="px-3 py-2 text-slate-700">' . self::cell($item, $column) . "</td>\n";
        }

        $attributes = [
            'class' => 'px-3 py-2 text-slate-700 cursor-pointer hover:bg-sky-50 oikaze-grid-edit',
            'tabindex' => '0',
            'role' => 'button',
            'title' => 'クリックして編集',
            'data-edit-attribute' => $spec['attribute'],
            'data-edit-pk' => (string) (int) $item->getAttributeValue('id'),
            'data-edit-value' => (string) $item->getAttributeValue($spec['attribute']),
            'data-edit-label' => self::label($column, $labelSource),
            'data-edit-input' => $spec['kind'],
        ];
        if ($spec['items'] !== null) {
            // JSON_HEX_* keeps tag/quote/ampersand characters out of the attribute
            // value before the generic HTML escaping on top
            $attributes['data-edit-items'] = (string) json_encode(
                $spec['items'],
                JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
            );
        }

        return '<td' . Html::attributes($attributes) . '>' . self::cell($item, $column) . "</td>\n";
    }

    /** @param array<string, mixed> $column */
    private static function cell(ActiveRecord $item, array $column): string
    {
        // YII2 DataColumn 'content' 相当: セル HTML 全体を callable で上書きする
        // (raw 出力。ユーザー入力を含める場合は開発者責任でエスケープする)
        if (isset($column['content']) && is_callable($column['content'])) {
            return (string) ($column['content'])($item);
        }

        // relation 列(旧構文): 親モデルの label 値（見つからなければ生 id）。
        // 新構文は 'attribute' => 'category.name' / 'value' => 'category.name' (M71)
        if (isset($column['relation']) && is_string($column['relation'])) {
            $related = $item?->{$column['relation']} ?? null;
            $labelAttr = is_string($column['relationLabel'] ?? null) ? $column['relationLabel'] : 'name';

            if ($related !== null && $related !== [] && !is_array($related)) {
                return Html::encode((string) $related->getAttributeValue($labelAttr));
            }

            return Html::encode(self::attributeValue($item, (string) ($column['attribute'] ?? '')));
        }

        // Yii2 相当: 'value' 文字列はドットパス属性として扱う('category.name')
        $value = isset($column['value']) && is_callable($column['value'])
            ? (string) ($column['value'])($item)
            : self::attributeValue($item, is_string($column['value'] ?? null)
                ? (string) $column['value']
                : (string) ($column['attribute'] ?? ''));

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

    /**
     * 削除用の hidden POST フォーム群(テーブル直後に出力)。セル内の削除ボタンは
     * `form="grid-delete-{id}"` 属性でこれを参照する — テーブル内に form をネスト
     * すると HTML として不正なため(監査修正: CSRF 無し GET 削除リンクは
     * 破壊的操作を CSRF 免除で置いてしまっていた)。
     *
     * @param list<\Oikaze\Db\ActiveRecord> $items
     */
    private static function deleteForms(array $items, string $csrf, string $baseUrl): string
    {
        if ($csrf === '' || $items === []) {
            return '';
        }

        $html = '';
        foreach ($items as $item) {
            $id = (int) $item->getAttributeValue('id');
            $html .= '<form id="grid-delete-' . $id . '" method="post" action="' . Html::encode($baseUrl . '/delete') . '">'
                . Html::csrfField($csrf)
                . '<input type="hidden" name="id" value="' . $id . '">'
                . "</form>\n";
        }

        return $html;
    }

    private static function actionsCell(ActiveRecord $item, string $csrf, string $baseUrl): string
    {
        $id = (int) $item->getAttributeValue('id');
        $linkClass = 'text-sky-600 hover:underline text-xs';

        $cell = '<td class="px-3 py-2 text-right whitespace-nowrap">'
            . '<a href="' . Html::encode($baseUrl . '/view/' . $id) . '" class="' . $linkClass . '">表示</a> '
            . '<a href="' . Html::encode($baseUrl . '/edit/' . $id) . '" class="' . $linkClass . ' ml-1.5">編集</a>';

        if ($csrf !== '') {
            // form= 属性でテーブル外の hidden POST form(id="grid-delete-{id}")
            // を参照する(削除セルに <form> をネストすると HTML として不正)
            $cell .= ' <button type="submit" form="grid-delete-' . $id
                . '" class="text-red-500 hover:text-red-700 text-xs">削除</button>';
        }
        // CSRF トークンが無い構成では削除操作を出さない(監査修正: CSRF 無し
        // GET 削除リンクは破壊的操作を CSRF 免除で置いてしまっていた)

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

    /**
     * 列見出し/モーダルタイトルのラベル解決。優先順: column['label'] >
     * labelSource(FilterModel または先頭 item)の attributeLabels()(= 生成モデルは
     * DB コメント由来) > attribute 名そのまま。
     *
     * @param array<string, mixed> $column
     */
    private static function label(array $column, ?ActiveRecord $labelSource): string
    {
        if (isset($column['label']) && is_string($column['label'])) {
            return $column['label'];
        }
        if (isset($column['attribute']) && is_string($column['attribute'])) {
            $attribute = $column['attribute'];
            if ($labelSource !== null) {
                // ドットパス('category.name')は連鎖先モデルのラベルを解決(M71)
                $resolved = str_contains($attribute, '.')
                    ? $labelSource->getAttributePathLabel($attribute)
                    : $labelSource->getAttributeLabel($attribute);
                if ($resolved !== '') {
                    return $resolved;
                }
            }

            return $attribute;
        }

        return (string) ($column['class'] ?? '');
    }
}

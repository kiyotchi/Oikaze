# class Oikaze\View\GridView

Tailwind-rendered grid table: sortable headers (links via Sort), a one-row filter form, data rows and a pager. Stateless render-only widget — all state lives in Sort / Pagination / the SearchModel, so apps can build their own markup and still reuse them

```php
GridView
```

```php
namespace Oikaze\View;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `GridView::widget(array $items, array $columns, Oikaze\Data\Sort $sort, Oikaze\Data\Pagination $pagination, ?Oikaze\Db\ActiveRecord $filterModel = null, string $baseUrl = '', array $options = …) : string` | — |

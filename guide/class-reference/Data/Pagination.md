# class Oikaze\Data\Pagination

Page descriptor shared by grid views and REST endpoints

```php
Pagination
```

```php
namespace Oikaze\Data;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$page: int` |  |
| `$pageParam: string` |  |
| `$perPage: int` |  |
| `$perPageParam: string` |  |
| `$total: int` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(int $page, int $perPage, int $total, array $baseParams = …, string $pageParam = 'page', string $perPageParam = 'per-page')` | — |
| `Pagination::fromQuery(array $query, int $total, int $defaultPerPage = 20, int $maxPerPage = 100, array $baseParams = …) : self` | — |
| `->links(string $baseUrl = '') : array` | hrefs for each page (1..pageCount), preserving other query params |
| `->offset() : int` | — |
| `->pageCount() : int` | — |

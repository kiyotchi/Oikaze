# class Oikaze\Web\Serializer

Model → array serializer with REST-friendly controls (M29):

```php
Serializer
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?array $fields = null, array $excludeFields = …, array $expand = …, array $extraFields = …, ?string $baseResource = null)` | — |
| `Serializer::forRequest(Psr\Http\Message\ServerRequestInterface $request, ?string $baseResource = null) : self` | クエリパラメータ(?fields=&exclude=&expand=)から Serializer を構成 |
| `->many(array $models) : array` | — |
| `->manyArrays(array $rows) : array` | Applies fields / exclude rules to prepared arrays (no expand support) |
| `->serialize(object $model) : array` | モデルを fields/exclude/expand/extra-fields で整形した配列に変換(M29) |
| `->withBaseResource(?string $class) : self` | — |

# trait Oikaze\Web\GridEditTrait

GridView セル編集モーダル(M62)の保存処理 — `POST {route}/update` の本体。

```php
GridEditTrait
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->gridEditAttributesFromColumns(array $columns) : array` | columns() の editOnGrid 属性から保存許可ホワイトリストを抽出する(M63) |
| `->gridEditBeforeSave(Oikaze\Db\ActiveRecord $item) : ?Psr\Http\Message\ResponseInterface` | 保存直前の拡張ポイント。非 null(Response)を返すと保存を中断する(M62) |
| `->gridEditUpdate(?Psr\Http\Message\ServerRequestInterface $request, ?string $modelClass, array $allowedAttributes = …) : ?Psr\Http\Message\ResponseInterface` | GridView セル編集モーダルの保存(POST {route}/update)を処理(JSON 契約・属性ホワイトリスト)(M62) |

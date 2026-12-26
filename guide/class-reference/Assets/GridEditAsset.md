# class Oikaze\Assets\GridEditAsset

GridView セル編集モーダルのランタイム JS(M62)。 `AssetManager::ensure([GridEditAsset::class])` で publish し、得られた URL を `GridView::widget(options: ['editJs' => [...]])` へ渡す。

```php
GridEditAsset extends AssetBundle
```

```php
namespace Oikaze\Assets;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$basePath: string` |  |
| `$js: array` |  |

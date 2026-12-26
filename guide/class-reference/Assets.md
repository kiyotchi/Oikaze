# Oikaze\Assets

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [AssetBundle](./Assets/AssetBundle.md) | abstract class | Declares the CSS/JS of a feature. Bundles may depend on other bundles. CSS entries listed in $tailwindEntry are compiled with the Tailwind CLI |
| [AssetManager](./Assets/AssetManager.md) | class | Publishes asset bundle files to a runtime directory with content-hashed URLs, and builds Tailwind CSS via the Tailwind CLI (npx @tailwindcss/cli) |
| [GridEditAsset](./Assets/GridEditAsset.md) | class | GridView セル編集モーダルのランタイム JS(M62)。 `AssetManager::ensure([GridEditAsset::class])` で publish し、得られた URL を `GridView::widget(options: ['editJs' => [...]])` へ渡す。 |

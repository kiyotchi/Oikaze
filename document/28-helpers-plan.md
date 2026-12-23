# 28. Yii2 ヘルパー計画（M64〜M69）

> **実装結果(2026-12-23)**: M64〜M69 全完了。全ヘルパーが `Oikaze\Helpers\` に実装され、706 tests / 3321 assertions・PHPStan 0。依存 `cebe/markdown ^1.2`・`ezyang/htmlpurifier ^4.18` を require 同梱。guide 18 章・クラスリファレンス(28 名前空間)に反映済み。

## 目的

Yii2 の `yii\helpers` 以下に相当するヘルパークラス群を `Oikaze\Helpers\` 名前空間に実装する。
挙動・命名は Yii2 を踏襲し、**`BaseXxx` + `Xxx extends BaseXxx` の二層構造**（継承カスタマイズ可能）を採る。

- 基準状態: M1〜M63 完了、**615 tests / 3019 assertions 全緑、PHPStan level 8 エラーゼロ**（2026-12-23）
- 品質基準: 各マイルストーン完了時に「全テスト緑 ＋ PHPStan level 8 エラーゼロ」を維持する
- 全ファイル `declare(strict_types=1);`
- 既存実装との関係:
  - `Inflector`（`src/Base/Inflector.php`、実装済み）はそのまま活用し、StringHelper 等から利用する
  - `Url`（`src/Web/Url.php`、M21 実装済み）はそのまま活用。`Helpers` には移さない
- Markdown / HtmlPurifier は **Yii2 と同一の依存を require 同梱**する（Symfony Mailer・NeuronAI 同様の方針）:
  - `cebe/markdown`（Markdown）
  - `ezyang/htmlpurifier`（HtmlPurifier）

## スコープ

| ID | ヘルパー / テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M64** | ArrayHelper + Json(完成 2026-12-23) | `ArrayHelper`（getValue/setValue/remove/index/getColumn/map/merge/multisort/group/filter/isAssociative/isIndexed/exists/in/toArray）、`Json`（encode/decode/errorToString） | — | M |
| **M65** | StringHelper + VarDumper(完成 2026-12-23) | `StringHelper`（truncate/truncateWords/basename/startsWith/endsWith/contains/byteLength/byteSubstring/countWords/ordinalize/UUID 生成）、`VarDumper`（dump/export） | — | M |
| **M66** | Html(完成 2026-12-23) | `Html`（tag/beginTag/endTag/a/img/label/checkbox/radio/textInput 等・active* 系・ul/ol/error 系・errorSummary・encode/decode/addClass/removeClass/Tailwind クラスプリセット） | — | L |
| **M67** | FileHelper + Ip(完成 2026-12-23) | `FileHelper`（normalizePath/copyDirectory/removeDirectory/createDirectory/findFiles/getMimeType 系/localize）、`Ip`（inRange/expandIPv6/toLong/getUserIP） | — | M |
| **M68** | Markdown + HtmlPurifier(完成 2026-12-23) | `Markdown`（process/processParagraph/processToc など cebe/markdown ラッパ）、`HtmlPurifier`（purify/process） | composer 同梱 | M |
| **M69** | Console + FormatConverter(完成 2026-12-23) | `Console`（ANSI 色/ansiFormat/confirm/select/input・既存 ProgressBar と連携）、`FormatConverter`（ICU↔PHP 日付フォーマット。`Formatter` と連携） | — | M |
| **M70** | Url ヘルパー(完成 2026-12-23) | `Url`(to/toRoute 委譲 + current/base/home/isRelative。`Web\Url` を正本として委譲)  | — | S |

## 推奨実装順序

```
M64 ArrayHelper+Json
  ↓
M65 StringHelper+VarDumper
  ↓
M66 Html（M64/65 を利用）
  ↓
M67 FileHelper+Ip ─ M68 Markdown+HtmlPurifier（独立・並行可）─ M69 Console+FormatConverter
```

推奨着手順: **M64 → M65 → M66 → M67 → M68 → M69**。

## 実装方針（各ヘルパー共通）

- 名前空間: `Oikaze\Helpers\`。PSR-4（`src/Helpers/`）。
- Yii2 二層パターン: `BaseArrayHelper`（抽象なし final）を避け、**`BaseXxx`（protected static を許す非 final）+ `Xxx extends BaseXxx`（final）**。ユーザーは `ArrayHelper` 相当の自前クラスを継承で差し替えられる。
- Tailwind クラスプリセット（M66）: 各要素種別ごとの既定 class を static マップで保持・差し替え可能（`Html::setTagClasses()`）。Bootstrap 相当の Widget は増やさず、GridView/ActiveForm からの出力に preset を効かせる。
- Console ヘルパー（M69）: 既存 `src/Console/ProgressBar.php`、`Command` の色出力と重複しない範囲で `Oikaze\Console\Console` ほぼ Yii2 互換の静的 API を提供。

## ドキュメント更新（完了時）

- `guide/src/` に利用ガイド章（helpers）を追加、`CHANGELOG.md` / `UPGRADING.md`（Markdown・HtmlPurifier の require 追加）を更新
- `src/Soyokaze/DocClassDescriptions.php` に新クラスの説明を追記
- `doc/build-guide --strict`・`doc/class-list` 再ビルドし生成物をコミット
- `document/15-roadmap.md` に M64〜M69 の表を追加し、完了時に ✅ 記録
- `document/INDEX.md` に本計画を追加

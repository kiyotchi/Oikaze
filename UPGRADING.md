# Upgrading Guide

`oikaze/oikaze` のバージョン間の移行手順を記録します（破壊的変更時に追記）。

## 0.x → 1.0（初回リリース）

- PHP 8.2 以上が必須（推奨 8.5）
- `composer require oikaze/oikaze:^1.0`
- アプリ側は `bin/oikaze new <App>` による生成と、`vendor/bin/oikaze` での CLI 実行が標準です

## 1.0 → v1.1.0(ヘルパー / Markdown / HtmlPurifier 同梱)· 2026-12-23 公開

- 破壊的変更なし。`composer.json` の `require` に `cebe/markdown ^1.2` と `ezyang/htmlpurifier ^4.18` が増えます(Yii2 と同一の依存)。`Oikaze\Helpers\` 名前空間のヘルパー群は常に利用可能です
- Markdown は入力を信頼するため、ユーザー入力の HTML は `HtmlPurifier::process()` を経由してください

## 1.0 → v1.1.0(Symfony Mailer 同梱)

- `composer.json` の `require` に `symfony/mailer ^7.4`(PHP 8.2+ 対応の 7.x 系を指定)が増えます。コードの破壊的変更はありません
- 既定のメーラーは LogMailer のまま変わらず、実送信は config で差し替えます:

```php
'mailer' => [
    'class' => \Oikaze\Mail\SymfonyMailer::class,
    'dsn' => 'smtp://localhost:1025',
    'logger' => ['class' => \Oikaze\Log\Logger::class],
],
```

- 旧 `PhpMailer`(mail() ラッパ)も引き続き利用可能です

## 1.0 → v1.1.0(Blade テンプレートエンジン)

- 破壊的変更なし。Blade はオプションで、`illuminate/view` を導入した場合のみ有効:
  `composer require illuminate/view` のうえ、`viewEngine => 'blade'`（アプリ）・
  `Controller::$viewEngine = 'blade'`（コントローラー）・`render($view, $params, 'blade')`（メソッド）のいずれかで選択。
  未導入・未選択のアプリは従来どおり生 PHP テンプレートで動作します。

## 1.0 → v1.1.0(GridView セル編集モーダル editOnGrid)

- 破壊的変更なし。追加 API は `soyokaze crud` 生成コントローラ（`use
  GridEditTrait` + `actionUpdate`）と `columns()` の `'editOnGrid' => true` 列のみで、
  指定が無いグリッドの表示・振る舞いは不変です。
- 生成コントローラを手書き改変している場合、再生成（`--force`）すると新テンプレート
  の trait/actionUpdate/`editJs` が入ります。旧テンプレートのままでも、手動で
  `use Oikaze\Web\GridEditTrait;` + `actionUpdate()` を足せば同等です。
- DB 層の既存バグ修正: `Command::bindValues([':名前' => ...])`（コロン付きキー）が
  無視されなくなります（旧挙動は「静かに 0 行マッチ」）。また SQLite の
  `isAutoIncrement` が正しい単一列 PK 判定になります。外部への影響は既存コードが
  コロン付きキーを期待しない限りありません。

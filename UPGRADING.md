# Upgrading Guide

`oikaze/oikaze` のバージョン間の移行手順を記録します（破壊的変更時に追記）。

## 0.x → 1.0（初回リリース）

- PHP 8.2 以上が必須（推奨 8.5）
- `composer require oikaze/oikaze:^1.0`
- アプリ側は `bin/oikaze new <App>` による生成と、`vendor/bin/oikaze` での CLI 実行が標準です

## 1.0 → 開発版（Symfony Mailer 同梱）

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

## 1.0 → 開発版（Blade テンプレートエンジン）

- 破壊的変更なし。Blade はオプションで、`illuminate/view` を導入した場合のみ有効:
  `composer require illuminate/view` のうえ、`viewEngine => 'blade'`（アプリ）・
  `Controller::$viewEngine = 'blade'`（コントローラー）・`render($view, $params, 'blade')`（メソッド）のいずれかで選択。
  未導入・未選択のアプリは従来どおり生 PHP テンプレートで動作します。

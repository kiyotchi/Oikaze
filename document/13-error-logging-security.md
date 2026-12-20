# 13. エラーハンドリング・ロギング・セキュリティ

## 目的
例外→レスポンス変換、ロギング、CSRF/CSP等のセキュリティ機能。

## ErrorHandler
```php
namespace Oikaze\Web;

class ErrorHandler {
    public bool $debugMode = false;     // APP_ENV === 'dev'
    public string $errorView;           // 本番用
    public string $debugView;           // 開発用（スタックトレース）
    public function handle(\Throwable $e, ServerRequestInterface $req): ResponseInterface;
}
```
- HTTP例外: `HttpException($status)` → 対応ステータス
- API 路線（`Request::isAjax()` / `Accept: application/json` / `/api` プレフィックス）:
  RFC 9457 Problem Details 形式
- 開発モード: 独自のトレースUI（ Laravel/Whoops 風、Tailwind 装飾）
- ログにはスタックトレース＋request id を付与（PSR-3）

## ロギング規約
- request id はミドルウェアで生成（`X-Request-Id` 受け入れ、なければ ULID風生成）。
- ログ形式: `[time] [level] [request_id] message {context}`
- PSR-3 チャンネル: `app`, `db`, `queue`, `ai`, `soyokaze`。

## セキュリティ
### CSRF
- `CsrfMiddleware`: 双送トークン（クッキー + hidden input）、SameSite=lax クッキー
- API（トークン認証）では CSRF 除外
### CSP / ヘッダ
- `SecurityHeadersMiddleware`: CSP / X-Content-Type-Options / Referrer-Policy
  既定値は保守的に（開発時は緩める設定が可能）
### パスワード
- `password_hash()` PASSWORD_DEFAULT、`Oikaze\Auth\Security::hashPassword()/verify()`
### XSS
- View の `encode()` で徹底。生HTML出力ヘルパーは `Html::raw()` と明示名に。
### Uploader
- 拡張子・MIME・サイズ検証は 06-validation の `file` バリデータを唯一の入口に。

## ロギング規約（M28 マルチターゲット）

`Oikaze\Log\Logger` は PSR-3 のまま複数ターゲットへ配信する:

- ターゲット: `TargetInterface` 実装 3 種同梱 — `FileTarget`（サイズ/日付ローテーション、
  `maxFiles`、`{date}` プレースホルダ）、`StreamTarget`（php://stdout/php://stderr）、
  `DbTarget`（`log` テーブルへ INSERT、失敗時は error_log に縮退。`ensureTable()` で作成可）。
- フィルタ: ターゲットごとに `levels`（ホワイトリスト）/ `except`（カテゴリ除外）、
  Logger 全体で `except`。カテゴリはコンテキストの `category` キー（例: `app`, `sql`, `auth`）。
- PSR-3 メッセージの `{placeholder}` はコンテキスト値で展開し、消費したキーは
  ターゲットへ渡すコンテキストから除く。
- `new Logger($filePath)`（旧単一ファイル）と Web Application 既定設定は後方互換で動作。

```php
$logger = new \Oikaze\Log\Logger(null, [
    'targets' => [
        new \Oikaze\Log\FileTarget(['path' => 'runtime/logs/app.log', 'rotateBy' => 'size', 'maxFiles' => 5]),
        ['class' => \Oikaze\Log\StreamTarget::class, 'stream' => 'php://stderr', 'levels' => ['error']],
        ['class' => \Oikaze\Log\DbTarget::class, 'connection' => $connection],
    ],
    'except' => ['sql'],
]);
$logger->info('slow query', ['category' => 'sql', 'duration_ms' => 250]);
```

## レート制限・セキュリティヘッダ（M29）

- `Oikaze\Web\RateLimiterMiddleware`: IP/ユーザー単位の固定ウィンドウ制限。M19 の
  `Oikaze\Cache\Cache`（File/Array/Db/APCu）を渡せば複数プロセス共有。超過は
  429 ＋ `Retry-After` ＋ `X-RateLimit-*`。ログインフォームの前段に置けば総当たり
  攻撃の抑止になる（`bucket` を分けて `identity` を `'ip'` にする構成例）。
- `Oikaze\Web\SecurityHeadersMiddleware`: 既定で `X-Content-Type-Options: nosniff`、
  `X-Frame-Options: DENY`、`Referrer-Policy: strict-origin-when-cross-origin`。
  CSP は設定で追加（既存ヘッダは保持）。

## 実装タスク
- [ ] ErrorHandler（HttpException/ProblemDetails/トレースUI）
- [ ] request id 生成 + ログ形式統一
- [ ] CsrfMiddleware + View ヘルパー連携
- [ ] SecurityHeadersMiddleware
- [ ] Auth\Security（password helpers）

## 受け入れ条件
- 存在しないルートで 404、API で JSON Problem Details、画面で整形404が返る
- フォームに CSRF トークンが注入され、無トークン POST が 403

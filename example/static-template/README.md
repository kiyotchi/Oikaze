# 静的テンプレート テストアプリ（M17）

`public/*.php` に置いた素の PHP ファイルをコントローラなしで URL から実行する
「静的テンプレート」機能（`document/希望機能/静的テンプレート.md`）を、実際に動かして確認するための
小さなテストアプリです。フレームワーク本体（リポジトリルート）の `vendor/autoload.php` を利用します。

## 起動

```bash
cd example/static-template

# 1) SQLite DB を作成し、デモデータ（顧客 24 件・注文 60 件）を投入
php ../../bin/oikaze migrate --path=migrations

# 2) 開発サーバを起動（DocumentRoot = public/、router.php 経由）
php -S 127.0.0.1:8080 -t public router.php
```

ブラウザで <http://127.0.0.1:8080/> を開きます（`/` は `SiteController` のランディングページ）。
PHP 8.2 以上が必要です。ローカルの `php` が古い場合は `/opt/homebrew/opt/php@8.4/bin/php` などを指定してください。

DB を作り直す場合は `runtime/demo.sqlite`（と `-shm` / `-wal`）を削除して `migrate` を再実行します。
DSN やデバッグ設定は `.env` で変更できます（環境変数 `OIKAZE_DB_DSN=...` を付けると `.env` より優先）。

## デモページ

| URL | ファイル | 確認できること |
|---|---|---|
| `/` | `views/site/index.php`（Controller） | ランディングページ（各デモへのリンク） |
| `/customer`・`/customer.php` | `public/customer.php` | `loadModelTemplate()` + `createModelObject()`、検索（`?q=` の OR + LIKE、`?city=` の完全一致）、静的 `orderBy`、動的ソート（`?sort=-age` 等）、`offset` / `limit`（5）、リレーション `$model->orders`（遅延ロード・hasMany） |
| `/orders` | `public/orders.php` | 複数条件の AND（`?item=` LIKE + `?min_point=` >=）、動的ソート、既定 `offsetKey=offset`、`limit` 10 |
| `/hello?name=Oikaze` | `public/hello.php` | `loadModelTemplate()` 不要の素の PHP テンプレート、`$_GET` / `$_SERVER` の同期 |
| `/site` | `controllers/SiteController.php` | 通常の Controller が静的テンプレートより優先される |
| `/site.php` | `public/site.php` | 同じ名前でも `.php` 付き URL はコントローラ解決に失敗し、静的テンプレートが実行される |
| `/assets/demo.css` | `public/assets/demo.css` | `router.php` が `.php` 以外の既存ファイルを直接配信する |
| `/order_unknown` | — | テンプレートが無ければ通常どおり 404 |

### 試して確認できる仕様

- 検索: `/customer?q=Tokyo`（name / city の OR LIKE）、`/customer?city=Tokyo&sort=-age`
- 動的ソート: `/customer?sort=name`、`/customer?sort=name,-id`、`/customer?sort=-city`（同値は主キー `id ASC` で安定化）
- ホワイトリスト外: `/customer?sort=not_allowed` → 無視され静的 `orderBy`（`id ASC`）にフォールバック
- ページング: `/customer?offset=5`、`/customer?offset=20`（総件数は `count`、表示は 5 件）
- 注文条件: `/orders?min_point=300&sort=-point`、`/orders?item=マウス`
- テンプレートが投げた例外・`loadModelTemplate()` 未呼び出しは 500（`OIKAZE_DEBUG=true` で詳細表示）
- `public/*.php` に直接アクセスしても `router.php` がフロントコントローラへ転送するため、
  `loadModelTemplate()` や DB 接続は前後処理込みで安全に実行される
  （本番 Apache/nginx では `public/index.php` 以外の `.php` をフロントコントローラ経由にする設定が必要）

## 構成

```
example/static-template/
├─ .env                 # OIKAZE_DB_DSN=sqlite:runtime/demo.sqlite など
├─ index.php            # フロントコントローラ（Application 起動・staticTemplates 設定）
├─ router.php           # php -S 用（静的アセット直接配信、.php はフロントへ）
├─ public/
│  ├─ index.php         # DocumentRoot エントリ（予約名のため静的テンプレート対象外）
│  ├─ customer.php      # 顧客一覧（検索・ソート・ページング・リレーション）
│  ├─ orders.php        # 注文一覧（条件検索・ソート）
│  ├─ hello.php         # 素の PHP テンプレート
│  ├─ site.php          # Controller 優先のデモ（/site.php でのみ実行）
│  └─ assets/demo.css   # 静的アセット
├─ controllers/SiteController.php  # ランディング（/）と /site（優先順位デモ）
├─ views/site/index.php
├─ migrations/          # customers / orders 作成 + デモデータ投入
└─ runtime/             # demo.sqlite（migrate で生成）
```

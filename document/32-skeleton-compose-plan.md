# `new` 雛形: docker compose 改訂 + vendor パス修正(M82)

作成日: 2026-12-24 / 承認: 2026-12-24(ユーザー報告により着手)
基準状態: v1.3.0(729 tests / 3422 assertions・PHPStan level 8 ゼロ)

## 1. 背景(ユーザー報告 2026-12-24)

M80 で同梱した `docker-compose.yml` を使うと雛形が起動しない:

```
Warning: require(/app/.././vendor/autoload.php): Failed to open stream: ...
```

- **原因 1(vendor パス)**: `NewCommand::vendorRequirePath()` はアプリルートが
  composer プロジェクトルート自身の場合も `'../vendor'` を返していた
  (`str_starts_with($vendorBase, $appRoot . '/')` が vendor がアプリ内にある場合に
  常に真になる誤判定)。`/app/../vendor` = `/`(プロジェクト外)を指して Fatal error。
- **原因 2(compose)**: MariaDB がコメント欄で、有効化してもデータがコンテナ内に
  閉じ込められ、ホスト側に出ない。また `php:8.4-cli` には `pdo_mysql` が無く
  Dockerfile なしでは MariaDB に接続できない。

ユーザー要望: MariaDB を使う場合はデータをホスト側へ出す
(`./db/data:/var/lib/mysql`・`./db/my.cnf`・`./db/sql` の形)。

## 2. 対応

### Fixed: vendor パス(アプリ == プロジェクトルート)

- `vendorRequirePath()`: vendor が appRoot 内にある場合は相対パス(`'vendor'`)を返す。
  外部(サブディレクトリ構成)のときは従来どおり `'../vendor'`。
- `patchComposerJson()`: 最寄り composer.json を**アプリ基点**(`findComposerJson($dir)`)
  で探す(composer.json と同階層の雛形を拾える)。PSR-4 パスはルート配置なら `'./'`、
  サブディレクトリなら相対パス(`'SubApp/'`・複数階層 `'apps/Admin/'` も対応)。

### compose 改訂(テンプレート再作成)

| 項目 | 内容 |
|---|---|
| MariaDB を既定で有効 | `db` サービス本構成化(MARIADB_* / healthcheck は Oikaze-docker と同構成) |
| **ホスト永続化** | `./db/data:/var/lib/mysql`・`./db/conf:/etc/mysql/conf.d`(my.cnf 任意)・`./db/init:/docker-entrypoint-initdb.d`(初期 SQL) |
| web イメージ | `build: ./docker/php` + 生成 `docker/php/Dockerfile`(`RUN docker-php-ext-install pdo_mysql`。intl/zip/gd はコメント例) |
| DSN | web の環境変数で `mysql:host=db;dbname=oikaze`(`getenv` が .env より優先)。SQLite への切替手順をコメントで明記 |
| `.gitignore` | `/db/data/` を追加(MariaDB データを git に入れない) |
| README | `docker compose up -d --build`(初回 --build)・`docker compose exec web php vendor/bin/oikaze migrate --path=migrations`・DB データ所在を案内 |

3306 のポート公開は既定コメント(ホスト衝突回避・必要時 `3307:3306` も案内)。

## 3. テスト

- `NewCommandTest`:
  - compose: `build: ./docker/php`・`./db/data:/var/lib/mysql`・`./db/conf`・
    `./db/init`・`mysql:host=db;dbname=oikaze` を検証(Mailpit/Migrate 案内は既存)
  - `docker/php/Dockerfile` 生成物: `php:8.4-cli` + `pdo_mysql`
  - `testAppAtComposerProjectRootResolvesVendorPath`: ルート生成で
    `require __DIR__ . '/vendor/autoload.php'`(`../vendor` でない)+ PSR-4 `'./'`
  - `testAppInSubDirectoryOfComposerProjectKeepsRelativeVendorPath`: 従来挙動の
    回帰確認(`../vendor` + `'SubApp/'`)
- 実機 E2E: 生成 → `docker compose up -d --build` → home 200 /
  `docker compose exec web php vendor/bin/oikaze migrate --path=migrations` で
  MariaDB 接続・`./db/data` のホスト側生成を確認

## タスク(M82)

| ID | 内容 | 状態 |
|---|---|---|
| **M82** | 雛形 vendor パス修正(ルート配置)+ docker compose 改訂(MariaDB 既定・ホスト永続化・Dockerfile 同梱) | ✅ 完了(2026-12-26 PR #20) |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。

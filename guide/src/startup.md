# スタートアップガイド

初めて Oikaze を使う方向けの手順書。コマンドはコピー&ペーストで進められます(PHP は 8.2 以上が必要です。macOS の既定 PHP が 8.1 の場合は `php8.4 …` のように 8.2+ バイナリを明示してください)。

## 1. 前提

| 項目 | 必要なもの |
|---|---|
| PHP | 8.2 以上(8.4 推奨) |
| Composer | 最新 |
| Node / Tailwind | ビューの CSS をビルドする場合のみ(npx @tailwindcss/cli) |
| DB | 不要(まずは SQLite で開始) |

## 2. Oikaze の取得

Phase 4(composer 配布)までの間は、このリポジトリから作業します。

```bash
git clone <this-repo> oikaze && cd oikaze
/opt/homebrew/opt/php@8.4/bin/php /opt/homebrew/bin/composer install
```

## 3. アプリ雛形を作る

```bash
bin/oikaze new MyApp --spa
cd MyApp
composer dump-autoload
```

`new` は `public/index.php`・フロントコントローラ・`.env`・SiteController・Tailwind エントリ・SPA 雛形(runtime + pages)を生成し、最寄りの composer.json へ PSR-4 を追記します。あわせて **`README.md`**(クイックスタート + Soyokaze の使い方)・**`.gitignore`**(vendor/runtime/.env/db data + OS/IDE 除け)・**`docker-compose.yml`**(開発環境: PHP + MariaDB(`./db/data` に永続化)+ Mailpit)・**`docker/php/Dockerfile`**(pdo_mysql 有効化)・**`public/.htaccess`**(Apache 用クリーン URL リライト)も出力します。Apache デプロイは `public/` を DocumentRoot にし、`AllowOverride All` を有効にすると `/site/list` 形式のクリーン URL で動作します。

雛形を composer プロジェクト配下のサブディレクトリ(`vendor/bin/oikaze new myapp` → `cd myapp`)に生成した場合、フロントコントローラは composer ルートの `../vendor` を参照します。生成される `docker-compose.yml` は composer ルート全体を `/app` にマウントし、実行ディレクトリを `/app/<アプリ名>` にすることで、composer autoload の相対 PSR-4 パスがホストと同じレイアウトで成立します(コンテナ内 CLI も `php ../vendor/bin/oikaze` とホストと同一の相対パス)。アプリをプロジェクトルートに生成した場合は `.:/app` のまま変更ありません。MariaDB は `localhost:3306`(ユーザー/パス `oikaze`)にホスト公開されます。ポート衝突時は `.env` の `OIKAZE_DB_PORT` 等を変更して `docker compose up -d` で再作成してください。

## 4. 起動する

```bash
bin/oikaze serve
# → http://localhost:8080 (Hello ページ + /site/info)
```

SPA は同一プロセスで動作します:

- `http://localhost:8080/` — SPA シェル(Home)
- `http://localhost:8080/about` — クライアントルート
- リロードや `/items/1` のディープリンクもシェル 200 で応答
- `http://localhost:8080/api/v1/health` — 生成された REST API(JSON)

## 5. DB マイグレーション

`.env` の `OIKAZE_DB_DSN` に SQLite を設定済み。ユーザー管理フローを使う場合は:

```bash
bin/oikaze db/migrate
bin/oikaze soyokaze model --table=users
bin/oikaze soyokaze crud --model=App\\models\\User
```

ジェネレータで作ったクラスの読み込みには `composer dump-autoload` を実行します。

## 6. デモアプリ

`example/` には実動作デモが同梱されています(SPA・静的テンプレートなど):

```bash
php -S 127.0.0.1:8085 -t example/spa/public example/spa/router.php
```

## 7. 次に読むもの

- [利用ガイド 目次](user-guide/00-toc.md) — 機能別の使い方(M49 で執筆)
- クラスリファレンス — `bin/oikaze doc/class-list`(M50)
- [キュー・スケジューラ](user-guide/08-queue-and-scheduler.md) — バックグラウンド処理(M49)

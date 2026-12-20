# Oikaze-docker

Oikaze の example アプリをローカルで動かすための Docker 環境です。

| サービス | イメージ | 用途 | URL / ポート |
|---|---|---|---|
| web | php:8.5-apache（Composer 付き） | example アプリ稼働 | http://localhost:8080 |
| db | mariadb:latest | アプリ DB（データは `./db/` に永続化） | localhost:3307（コンテナ内は `db:3306`) |
| mailpit | axllent/mailpit:latest | メール受信確認 | http://localhost:8025（SMTP は内部 `mailpit:1025`) |

## 起動

```bash
cd Oikaze-docker
docker compose up -d
```

起動時に `web` コンテナが自動で:

1. `vendor/` が無ければ `composer install`（フレッシュクローン対応）
2. MariaDB の起動を待機
3. `example/migrations` を MariaDB（`oikaze_example`）へ適用

初回は `./db/` にデータが作られます（`.gitignore` 済み）。

## 接続情報

- DB: `oikaze` / `oikaze` / DB `oikaze_example`（root: `oikaze-root`）
- アプリは環境変数（`OIKAZE_DB_DSN/USER/PASS`）越しに接続します。
  実環境変数は `example/.env` より常に優先される（`Env::load` の immutable 読み込み）ため、
  ホスト側の `.env` は SQLite のままでも Docker では MariaDB が使われます。
- PHP の `mail()` は msmtp 経由で Mailpit に配信されます（`php/php/oikaze.ini`）。

## リセット

```bash
docker compose down
rm -rf db/          # DB を初期化
```

## PHP 拡張（イメージに同梱）

- 既定: mbstring / iconv / curl / openssl / sodium / dom・xml系 / sqlite3 / session / OPcache
- 追加: pdo_mysql / mysqli / intl / gd / zip / bcmath / sockets / pcntl / exif / soap / **imagick**
- pecl: xdebug（既定 `mode=off`、使う時は `xx-xdebug.ini` で `xdebug.mode=debug` に変更）
- Composer（`composer:2` イメージから同梱、`COMPOSER_ALLOW_SUPERUSER=1`）

## ファイル構成

```
Oikaze-docker/
├─ docker-compose.yml
├─ db/                 # MariaDB データ（起動後に生成・無視対象）
└─ php/
   ├─ Dockerfile
   ├─ entrypoint.sh    # DB 待ち → マイグレーション → Apache
   ├─ apache/oikaze.conf   # DocumentRoot を example/public に + FallbackResource
   └─ php/oikaze.ini
```

# %NS% — Oikaze アプリケーション雛形

<!-- @generated Oikaze — safe to regenerate -->

## クイックスタート

```bash
composer dump-autoload        # PSR-4 マッピングの反映(new 実行直後に 1 度だけ)

# 起動(どちらか)
php -S 127.0.0.1:8080 router.php    # PHP ビルトインサーバー(SQLite)
docker compose up -d --build        # 開発環境一式(初回は --build/MariaDB + Mailpit)

# DB マイグレーション
php %VENDOR_BIN% migrate --path=migrations                 # ビルトインサーバーの場合
docker compose exec web php %VENDOR_BIN% migrate --path=migrations  # Docker の場合
```

- アプリ: http://localhost:8080/
- メール受信 UI(Mailpit): http://localhost:8025/
- MariaDB: `localhost:3306`(ユーザー/パス/DB 名は `oikaze`・DBeaver/TablePlus 等からホスト接続可)
- MariaDB のデータはホストの `./db/data/` に永続化されます(コンテナを消しても残る)。
- ポート衝突時は `.env` の `OIKAZE_WEB_PORT` / `OIKAZE_DB_PORT` / `OIKAZE_MAILPIT_PORT`
  / `OIKAZE_SMTP_PORT` を変更(yaml 編集不要)。`docker compose up -d` での再作成が必要です。

## コード生成(Soyokaze)

DB 接続は `.env` の `OIKAZE_DB_DSN` から読み込まれます。

```bash
# 生成元テーブルを用意したら(手書きの migration か soyokaze migration で)
%VENDOR_BIN% soyokaze model --table=users --out=%OUT% --namespace=%NS%
%VENDOR_BIN% soyokaze crud  --table=users --out=%OUT% --namespace=%NS%
%VENDOR_BIN% soyokaze api   --model=%NS%\models\User --out=%OUT% --namespace=%NS% --prefix=/api/v1
%VENDOR_BIN% soyokaze auth  --out=%OUT% --namespace=%NS%

# 生成クラスの読み込みは composer dump-autoload で反映
```

他のジェネレータ: `form / view / controller / module / migration / spa / job / middleware / command / seed`
(`--spa` プリセット付きの雛形で spa は最初から入っています)

## 主な CLI コマンド

```bash
%VENDOR_BIN% list              # コマンド一覧
%VENDOR_BIN% route/list        # ルーティング確認
%VENDOR_BIN% queue/listen      # キューワーカー
%VENDOR_BIN% schedule/run      # cron 式スケジューラ
```

## Soyokaze Web UI(ブラウザでコード生成)

CLI の代わりにブラウザから生成・dry-run diff プレビュー・選択ファイル適用ができます。
アクセス先: `http://localhost:8080/soyokaze`

1. `.env` に `OIKAZE_ENABLE_UI=true` を追記(`OIKAZE_DEBUG=true` との両立が必須。片方欠けで 403)
2. **RBAC の付与が必要**: この雛形は `SessionMiddleware` を配線しているため、
   `User` コンポーネントが常に存在し、RBAC 未設定だと fail-closed(RBAC 優先設定時も
   `soyokaze` パーミッションを持たないユーザーは 403)。開発用に `guest` ロールへ
   `soyokaze` 権限を付与すると全員が使えるようになります
3. 生成器一覧 → `/soyokaze/form/{generator}` で入力 → `preview`(dry-run・差分プレビュー) → `apply`(選択ファイルのみ書き込み)
4. 適用後に `composer dump-autoload`

- 本番では必ず `OIKAZE_ENABLE_UI` を false のままにしてください(雛形の配線は変更不要)

## 生成物の構成

| パス | 内容 |
|---|---|
| `public/index.php` | DocumentRoot 用の 1 行ラッパ(Apache/Nginx はこのディレクトリを指す) |
| `public/.htaccess` | Apache 用クリーン URL リライト(実在ファイルは直配信・残りを index.php へ) |
| `index.php` | フロントコントローラ(.env 読み込み・Application 起動) |
| `router.php` | `php -S` 用ルータ(静的ファイルは public/ から配信) |
| `.env` | 環境値(DEBUG / DB DSN / ロケール / アプリ名 / Web UI) |
| `docker-compose.yml` | 開発環境(PHP・MariaDB・Mailpit / DB データは `./db/data` に永続化) |
| `docker/php/Dockerfile` | web 用イメージ(pdo_mysql 有効化) |
| `controllers/`, `views/`, `assets/` | SiteController と Tailwind エントリ |
| `models/`, `migrations/`, `jobs/` | 空ディレクトリ(.gitkeep) |

## デプロイ(Apache)

`public/` を DocumentRoot にすると `public/.htaccess` の mod_rewrite でクリーン URL
(`/site/list` など・`index.php` 非露出)で動作します。実在ファイル/ディレクトリは
そのまま配信されます。`AllowOverride All` を有効にしてください。

## 次に読むもの

- スタートアップガイド: https://github.com/kiyotchi/Oikaze/tree/main/guide (startup.html)
- 利用ガイド: 同ディレクトリの user-guide/

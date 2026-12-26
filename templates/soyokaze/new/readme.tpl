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

CLI の代わりにブラウザから生成・dry-run 差分プレビュー・選択ファイル適用ができます。
アクセス先: `http://localhost:8080/soyokaze`(既定は 403)。

### 有効化手順

**1. `.env` で 2 つのフラグを true にする**(両方必要・片方欠けで 403 のまま):

```dotenv
OIKAZE_DEBUG=true
OIKAZE_ENABLE_UI=true
```

**2. RBAC 初期化 + 権限付与**(アプリ配下で実行。RBAC は fail-closed のため必須)。\
   `guest` ロールへ付与すると、未ログインを含む全員が UI を使えます(開発用):

```bash
php %VENDOR_BIN% rbac/init                        # auth_* テーブル作成(1 度だけ)
php %VENDOR_BIN% rbac/grant soyokaze --role=guest # soyokaze 権限を guest へ付与
```

- DB は `.env` / 環境変数の `OIKAZE_DB_DSN` を使用(Docker 実行時はコンテナ内で:
  `docker compose exec web php %VENDOR_BIN% rbac/init`)
- DBeaver 等での確認: `auth_item`(`soyokaze` = permission・`guest` = role) +
  `auth_item_child`(`guest` → `soyokaze`)
- 特定ユーザーだけに付与する場合: `php %VENDOR_BIN% rbac/grant soyokaze --user=<id>`

**3. アクセス**: `http://localhost:8080/soyokaze` → 生成器一覧 →
`/soyokaze/form/{generator}` で入力 → `preview`(dry-run・差分プレビュー)→
`apply`(選択ファイルのみ書き込み)

**4. 適用後に `composer dump-autoload`**(生成クラスの autoload 反映)

トラブルシュート(403 のままの場合):

- `.env` の両フラグを確認(値は文字列 `true`。`1` でも可)
- RBAC の付与確認: DBeaver で `auth_item_child` に `guest` → `soyokaze` 行があるか
  (無ければ手順 2 を再実行)
- `.env` 変更後はビルトインサーバーなら再読込不要、 Docker なら `docker compose up -d web` で再作成

本番では必ず `OIKAZE_ENABLE_UI` を false のままにしてください(雛形の配線は変更不要)。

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

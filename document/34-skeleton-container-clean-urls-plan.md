# `new` 雛形: composer サブディレクトリ配置のコンテナ修正 + `public/.htaccess`(M84)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: v1.4.0(732 tests / 3450 assertions・PHPStan level 8 ゼロ)

## 1. 背景(ユーザー報告 2026-12-26)

v1.4.0 で `composer update` → 既存雛形で `docker compose up` → `http://localhost:8080/` が
**404**:

```
Oikaze\Base\NotFoundException: Unable to resolve controller for path "/".
```

- **原因(M83 の vendor マウント方式の不十分さ)**: composer が生成する autoload の
  PSR-4 は `"Myapp\\": "myapp/"` が **vendor の親ディレクトリ(composer ルート)基準の
  相対パス**として autoload_psr4.php に書かれており、実行時の `$baseDir` は
  autoload ファイルの場所から導出される。コンテナ内で vendor を `/vendor` にマウント
  すると `baseDir = /` となり、`/myapp/controllers/SiteController` を autoload できず
  ルーティング解決が失敗する。
- 別要望: **クリーン URL 用の `public/.htaccess` が無い**(Apache デプロイ時に
  `index.php` が URL に露出する・リライト設定を自作する必要がある)。

## 2. 対応

### compose: composer ルート全体のミラーマウント

サブディレクトリ配置(vendor がアプリ配下にない)のとき:

| 項目 | 値 |
|---|---|
| `web.volumes` | `../:/app`(composer ルートを `/app` に)`※段数は composer ルートの深さで自動算出` |
| `web.working_dir` | `/app/<アプリ相対パス>`(例: `/app/myapp`) |
| コンテナ内 CLI | `php ../vendor/bin/oikaze ...`(ホストの `cd myapp` 後と同一の相対パス) |

- ホスト・コンテナで レイアウトが完全一致 → autoload の相対 PSR-4 がそのまま成立。
- M83 の `../vendor:/vendor`・`../vendor:/app/vendor` マウントは**廃止**(誤った baseDir
  を生む)。フロントコントローラの `require ../vendor` は `/app/myapp/../vendor` =
  `/app/vendor` に解決され、autoload ファイルも同一ツリーに載る。
- アプリ == composer ルート配置は従来どおり `.:/app` + `working_dir: /app` +
  `php vendor/bin/...`(変化なし)。
- `container_name` 固定(oikaze-app-web 等)を廃止 → compose プロジェクト名ベースの
  自動命名に(複数プロジェクトでの名前衝突を回避)。

### `public/.htaccess`(クリーン URL)

新テンプレート `htaccess.tpl`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    # 実在ファイル/ディレクトリはそのまま配信(静的アセット)
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    # クリーン URL: 残りはすべてフロントコントローラへ
    RewriteRule ^ index.php [L]
</IfModule>
```

- `php -S` 用の `router.php` と同等の挙動(静的は直配信・その他はフロントコントローラ)。
- Apache/Nginx デプロイは `public/` を DocumentRoot にする案内を README に追記。

### README / compose ヘッダ

CLI 例は `%VENDOR_BIN%` プレースホルダ(ルート配置 `vendor/bin/oikaze` /
サブディレクトリ `../vendor/bin/oikaze`)で生成し、両配置で正しくなる。
README の構成表に `public/.htaccess` を追加。

## 3. テスト

- `NewCommandTest`:
  - サブディレクトリ生成: compose に `../:/app`・`working_dir: /app/<アプリ>`・
    `php ../vendor/bin/oikaze`・`../vendor:/vendor` が**無い**こと
  - ルート生成: `working_dir: /app`・`- .:/app`・`php vendor/bin/oikaze`(従来どおり)
  - `public/.htaccess`: mod_rewrite + `index.php` リライトを検証
- 実機 E2E: Packagist v1.4.0 の vendor + 本ブランチの雛形テンプレートで
  生成 → `docker compose up` → `/`(200)・`/site/info`(200・JSON)・未知パス
  (404 エラーページ)を curl で確認。

## タスク(M84)

| ID | 内容 | 状態 |
|---|---|---|
| **M84** | compose の composer ルートミラーマウント(`/app` + working_dir)/ CLI パス修正/ container_name 廃止 + `public/.htaccess` 追加 | ✅ 完了(2026-12-26): 732 tests / 3463 assertions・PHPStan 0・実機 E2E 合格 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ + 実機 E2E(curl 200)。

# 新 `new` 雛形の充実(M80)

作成日: 2026-12-24 / 承認: 2026-12-24(ユーザー指示「この内容で着手してください」)
基準状態: v1.2.0(728 tests / 3382 assertions・PHPStan level 8 ゼロ)

## 1. 背景

`oikaze new` が生成する雛形は `vendor/bin/oikaze new` で入手できるが、利用者が生成直後に
迷う点がユーザー指摘(2026-12-24)として残っていた:

1. **Docker での起動**を考えると `docker-compose.yml` のサンプルが無い
2. `.env` のサンプルが SQLite 前提寄りで、mail・セッション系の項目案内が無い
3. **Soyokaze の実行方法**を示す `README.md` が無い
4. **主要 IDE の設定ファイル/フォルダ**を除外する `.gitignore` の既定が無い

なお「create-project パッケージ化」の計画(PR #16)は 2026-12-24 にロールバック済み。
当面は `new` の生成物を充実させる路線で進める。

## 2. スコープ(M80)

生成物に以下を追加・充実:

| ファイル | 内容 |
|---|---|
| `docker-compose.yml`(新規) | 開発環境サンプル: `web`(php:8.4-cli + `php -S 0.0.0.0:8080 router.php`)・`mailpit`(SMTP :1025 / UI :8025)。MariaDB サービスと `OIKAZE_DB_DSN` の MySQL 差し替え方法はコメント欄。pdo_mysql は php 公式イメージ非内蔵のため、Dockerfile での有効化を案内 |
| `README.md`(新規) | クイックスタート(`php -S` or `docker compose up`)・`migrate --path=migrations`・Soyokaze の model/crud/api/auth の使い方(`--out`/`--namespace` は %NS%/%OUT% プレースホルダ展開)・主 CLI コマンド・生成物の構成表 |
| `.gitignore`(新規) | `/vendor/` `/node_modules/` `/runtime/` `.env` + OS(`.DS_Store` `Thumbs.db`) + IDE(`.idea/` `.vscode/` `*.iml` `*.sublime-*` `*.swp`) |
| `.env`(充実) | 既存の LANG/APP_NAME/DB に加え、`OIKAZE_MAIL_FROM`(Notification の From)・`OIKAZE_COOKIE_SECRET`(front controller の Session `cookieSecret` への配線必要を注記)のコメント例。SQLite/MySQL の両 DSN 例を明示 |

### 実装上の制約(確認済み)

- フレームワークが自動で読む環境変数は `OIKAZE_DEBUG`・`OIKAZE_LANG`・`OIKAZE_APP_NAME`・
  `OIKAZE_DB_DSN/USER/PASS`・`OIKAZE_MAIL_FROM`・`OIKAZE_MYSQL_DSN`(テスト用)のみ。
  メール DSN は `SymfonyMailer` へのコンストラクタ配線で扱うため、README/.env では「フロント
  コントローラで配線」と注記する(存在しない env キーを案内しない)。
- `docker-compose.yml` の `web` は公式 `php:8.4-cli` を使用(`pdo_sqlite` 内蔵・ビルド不要)。
  MariaDB の healthcheck・TZ は monorepo の `Oikaze-docker/` の知見を踏襲。

## 3. テスト

- `tests/Unit/NewCommandTest.php`:
  - 期待生成物リストに `README.md` `.gitignore` `docker-compose.yml` を追加
  - README: クイックスタート・Soyokaze コマンド・プレースホルダ未残存
  - .gitignore: vendor/node_modules/runtime/.env + `.idea/` `.vscode/`
  - docker-compose: `php:8.4-cli`・`php -S` コマンド・mailpit・migrate 案内・コメント付き db ブロック
  - `.env`: MAIL_FROM・COOKIE_SECRET・MySQL DSN 例の存在

## 4. ドキュメント

- `guide/src/startup.md` §3: 生成物一覧に README/.gitignore/docker-compose を追記
- `CHANGELOG.md`: `[Unreleased]` / Added に記載
- `doc/build-guide --strict`・`doc/class-list` を再ビルドし生成物をコミット

## 5. タスク一覧(M80)

| ID | 内容 | 状態 |
|---|---|---|
| **M80** | `new` 生成物に README/.gitignore/docker-compose を追加・`.env` 充実 + テスト + guide/CHANGELOG | ✅ 完了(2026-12-24・PR #17): 728 tests / 3409 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。完了時はロードマップ表・本書・INDEX.md を更新。

# `new` 雛形: MariaDB のホスト側ポート既定公開 + ポートの .env 変数化(M85)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: v1.4.1(732 tests / 3463 assertions・PHPStan level 8 ゼロ)

## 1. 背景(ユーザー報告 2026-12-26)

v1.4.1 雛形で `docker compose up` 後、ホスト側 DBeaver から MariaDB に接続できない。

- **原因**: 生成 compose は `3306` ポート公開がコメント化(ポート衝突回避の既定)。
  さらに yaml を直した後に `docker compose up -d` しないと反映されない(ユーザーは
  ここで二重につまずき → `up -d db` での再作成が必要)。
- 生成物が「そのままではホスト接続できない」のは雛形品質として不適切。
  衝突回避も **yaml 編集ではなく `.env` 変数**でできるべき。

## 2. 対応

| 項目 | 内容 |
|---|---|
| DB ポート既定公開 | db サービスに `"${OIKAZE_DB_PORT:-3306}:3306"`(コメント解除作業不要) |
| ポート全面変数化 | web `${OIKAZE_WEB_PORT:-8080}` / mailpit `${OIKAZE_MAILPIT_PORT:-8025}` + SMTP `${OIKAZE_SMTP_PORT:-1025}` |
| .env | 「Docker compose のホスト側ポート」節を追加(既定値コメント。compose は同ディレクトリの .env を自動読込) |
| README | MariaDB 接続情報(`localhost:3306`・oikaze/oikaze)とポート変更手順を追記 |
| compose ヘッダ | DB 接続先と .env ポート変更の案内 |

ポート衝突時は `.env` に `OIKAZE_DB_PORT=3307` などと書くだけで済む(実行の再作成
`docker compose up -d` は必要)。

## 3. テスト

- `NewCommandTest`:
  - compose に 4 ポートの `${VAR:-既定}` 形式が含まれること
  - `.env` に `OIKAZE_WEB_PORT` / `OIKAZE_DB_PORT` / `OIKAZE_MAILPIT_PORT` /
    `OIKAZE_SMTP_PORT` の案内があること
  - README に `localhost:3306` 接続案内があること
- 実機 E2E(v1.4.1 vendor 生成物): `.env` に
  `OIKAZE_WEB_PORT=8180 / OIKAZE_DB_PORT=3388 / OIKAZE_MAILPIT_PORT=8525 /
  OIKAZE_SMTP_PORT=9125` を指定して `up -d` →
  `docker ps` のマッピング確認 + web(8180) 200 + ホスト PDO で db(3388) 接続 OK +
  mailpit(8525) 200。**上書きなし時**は `docker compose config` で
  published 3306/8025/1025/8080(既定値動作)を確認。

## タスク(M85)

| ID | 内容 | 状態 |
|---|---|---|
| **M85** | 雛形 compose の MariaDB ホスト公開既定化 + 全ポートの `.env` 変数化 | ✅ 完了(2026-12-26): 732 tests / 3472 assertions・PHPStan 0・実機 E2E 合格 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ + 実機 E2E。

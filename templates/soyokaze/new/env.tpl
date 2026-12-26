# @generated Oikaze — safe to regenerate
# Application environment
OIKAZE_DEBUG=true

# --- アプリケーション ---
# Locale (ja | en) and application name (shown in titles / CLI)
# OIKAZE_LANG=ja
# OIKAZE_APP_NAME=MyApp

# --- データベース ---
# SQLite(既定。他の設定不要)
# OIKAZE_DB_DSN=sqlite:runtime/app.sqlite
# MySQL / MariaDB
# OIKAZE_DB_DSN=mysql:host=127.0.0.1;dbname=myapp
# OIKAZE_DB_USER=
# OIKAZE_DB_PASS=

# --- メール ---
# Notification(mail チャンネル)の From。既定は no-reply@localhost
# OIKAZE_MAIL_FROM=no-reply@example.com
# 送信トランスポート(SymfonyMailer の DSN 例: smtp://localhost:1025)は
# フロントコントローラ(index.php)で MailerInterface を配線して使います。

# --- セッション ---
# Cookie 署名・暗号化キー(本番では必ず変更してください)。
# フロントコントローラで Session コンポーネントの 'cookieSecret' に設定して使用。
# OIKAZE_COOKIE_SECRET=change-me-before-production

# --- Soyokaze Web UI(/soyokaze) ---
# Gii 相当のコード生成 UI。OIKAZE_DEBUG=true との両立が必要(既定は 403=無効)。
# 本番では必ず false のまま / 有効化する場合は RBAC の soyokaze 権限で制御。
# OIKAZE_ENABLE_UI=false

# --- Docker compose のホスト側ポート(docker/docker-compose.yml 用) ---
# docker compose は同じディレクトリの .env を読み込むため、ポート衝突時は
# ここの値を変えるだけで済みます(yaml 編集不要)。
# OIKAZE_WEB_PORT=8080      # アプリ(http://localhost:<PORT>)
# OIKAZE_DB_PORT=3306       # MariaDB(DBeaver/TablePlus 等はここに接続)
# OIKAZE_MAILPIT_PORT=8025  # Mailpit 受信 UI
# OIKAZE_SMTP_PORT=1025     # Mailpit SMTP

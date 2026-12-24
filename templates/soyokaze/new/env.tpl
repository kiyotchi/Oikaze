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

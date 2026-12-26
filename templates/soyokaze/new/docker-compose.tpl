# @generated Oikaze — development stack sample
#
#   web     : PHP 8.4(pdo_mysql 有効化 Dockerfile 付き)で `php -S 0.0.0.0:8080 router.php`
#   db      : MariaDB(データはホストの ./db/data に永続化)
#   mailpit : SMTP(:1025) + 受信 UI(:8025)
#
#   起動:   docker compose up -d --build(初回は --build が必要)
#   Web:    http://localhost:8080
#   Mail:   http://localhost:8025
#   DB:     localhost:3306(DBeaver/TablePlus 等から oikaze/oikaze で接続可)
#
#   ポートは .env で変更できます(OIKAZE_WEB_PORT / OIKAZE_DB_PORT /
#   OIKAZE_MAILPIT_PORT / OIKAZE_SMTP_PORT)。衝突時は yaml 編集不要。
#
#   コンテナ内 CLI:
#     docker compose exec web php %VENDOR_BIN% list
#     docker compose exec web php %VENDOR_BIN% migrate --path=migrations
#
%LAYOUT_NOTE%
# SQLite で開発する場合: web.environment の OIKAZE_DB_DSN を
#   sqlite:%CONTAINER_APP_DIR%/runtime/app.sqlite に変更し、db サービスのコメントを解除して
#   depends_on から db を削除してください。

services:
  web:
    build: ./docker/php
    working_dir: %CONTAINER_APP_DIR%
    command: php -S 0.0.0.0:8080 router.php
    ports:
      - "${OIKAZE_WEB_PORT:-8080}:8080"
    volumes:%WEB_VOLUMES%
    environment:
      OIKAZE_DEBUG: "true"
      OIKAZE_DB_DSN: mysql:host=db;dbname=oikaze
      OIKAZE_DB_USER: oikaze
      OIKAZE_DB_PASS: oikaze
      TZ: Asia/Tokyo
    depends_on:
      db:
        condition: service_healthy
      mailpit:
        condition: service_started

  db:
    image: mariadb:latest
    # ホストから直接接続可(DBeaver 等). 衝突時は .env の OIKAZE_DB_PORT を変更
    ports:
      - "${OIKAZE_DB_PORT:-3306}:3306"
    volumes:
      # データはホストに永続化(コンテナ内に閉じ込めない)
      - ./db/data:/var/lib/mysql
      # 任意: 設定(my.cnf 例: [mysqld] character-set-server=utf8mb4)
      - ./db/conf:/etc/mysql/conf.d
      # 任意: 初回起動時の初期化 SQL(db/init/*.sql)
      - ./db/init:/docker-entrypoint-initdb.d
    environment:
      MARIADB_DATABASE: oikaze
      MARIADB_USER: oikaze
      MARIADB_PASSWORD: oikaze
      MARIADB_ROOT_PASSWORD: change-me
      TZ: Asia/Tokyo
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 5s
      timeout: 3s
      retries: 10

  mailpit:
    image: axllent/mailpit:latest
    ports:
      - "${OIKAZE_MAILPIT_PORT:-8025}:8025"   # 受信 Web UI
      - "${OIKAZE_SMTP_PORT:-1025}:1025"      # SMTP
    environment:
      TZ: Asia/Tokyo

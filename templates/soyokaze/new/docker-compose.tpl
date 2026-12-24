# @generated Oikaze — development stack sample
#
#   web     : PHP(php 公式イメージ)で `php -S 0.0.0.0:8080 router.php` を起動
#   mailpit : SMTP(:1025) + 受信 UI(:8025)
#   db      : MariaDB(コメント解除時に有効。既定の .env は SQLite を使用)
#
#   起動:   docker compose up -d
#   Web:    http://localhost:8080
#   Mail:   http://localhost:8025
#
#   CLI(コンテナ内):
#     docker compose exec web php vendor/bin/oikaze list
#     docker compose exec web php vendor/bin/oikaze migrate --path=migrations
#
# ※ php:8.4-cli には pdo_sqlite が内蔵されています。MariaDB を使う場合は
#   pdo_mysql を追加で有効化する必要があります(下記の web.command コメント参照)。

services:
  web:
    image: php:8.4-cli
    container_name: oikaze-app-web
    working_dir: /app
    command: php -S 0.0.0.0:8080 router.php
    ports:
      - "8080:8080"
    volumes:
      - .:/app
    environment:
      OIKAZE_DEBUG: "true"
      # 既定は SQLite（php:8.4-cli に pdo_sqlite 内蔵・追加設定不要）
      OIKAZE_DB_DSN: sqlite:/app/runtime/app.sqlite
      # MariaDB を使う場合(compose 内の db サービスを合わせてコメント解除):
      #   OIKAZE_DB_DSN: mysql:host=db;dbname=oikaze
      #   OIKAZE_DB_USER: oikaze
      #   OIKAZE_DB_PASS: oikaze
      TZ: Asia/Tokyo
      # MariaDB 利用時は pdo_mysql の有効化が必要です。例:
      #   Dockerfile で `docker-php-ext-install pdo_mysql` したイメージに差し替える
      #   （command は `php -S 0.0.0.0:8080 router.php` のまま）
    depends_on:
      - mailpit

  mailpit:
    image: axllent/mailpit:latest
    container_name: oikaze-app-mailpit
    ports:
      - "8025:8025"   # 受信 Web UI
      - "1025:1025"   # SMTP
    environment:
      TZ: Asia/Tokyo

  # MariaDB を使う場合のみコメント解除(web 側の OIKAZE_DB_DSN も書き換え):
  # db:
  #   image: mariadb:latest
  #   container_name: oikaze-app-db
  #   ports:
  #     - "3306:3306"
  #   environment:
  #     MARIADB_DATABASE: oikaze
  #     MARIADB_USER: oikaze
  #     MARIADB_PASSWORD: oikaze
  #     MARIADB_ROOT_PASSWORD: change-me
  #     TZ: Asia/Tokyo
  #   healthcheck:
  #     test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
  #     interval: 5s
  #     timeout: 3s
  #     retries: 10

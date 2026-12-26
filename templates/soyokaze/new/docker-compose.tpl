# @generated Oikaze — development stack sample
#
#   web     : PHP 8.4(pdo_mysql 有効化 Dockerfile 付き)で `php -S 0.0.0.0:8080 router.php`
#   db      : MariaDB(データはホストの ./db/data に永続化)
#   mailpit : SMTP(:1025) + 受信 UI(:8025)
#
#   起動:   docker compose up -d --build(初回は --build が必要)
#   Web:    http://localhost:8080
#   Mail:   http://localhost:8025
#
#   コンテナ内 CLI:
#     docker compose exec web php vendor/bin/oikaze list
#     docker compose exec web php vendor/bin/oikaze migrate --path=migrations
#
#   ※ composer プロジェクトのサブディレクトリに生成した場合は、web.volumes に
#     composer ルートの vendor をコンテナへ見せるためのマウント
#     (../vendor → /vendor と /app/vendor)が自動的に追加されます。
#
# SQLite で開発する場合: web.environment の OIKAZE_DB_DSN を
#   sqlite:/app/runtime/app.sqlite に変更し、db サービスのコメントを解除して
#   depends_on から db を削除してください。

services:
  web:
    build: ./docker/php
    container_name: oikaze-app-web
    working_dir: /app
    command: php -S 0.0.0.0:8080 router.php
    ports:
      - "8080:8080"
    volumes:
      - .:/app%VENDOR_MOUNT%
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
    container_name: oikaze-app-db
    # ホストから直接接続する場合のみコメント解除(衝突時は 3307:3306 などへ)
    # ports:
    #   - "3306:3306"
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
    container_name: oikaze-app-mailpit
    ports:
      - "8025:8025"   # 受信 Web UI
      - "1025:1025"   # SMTP
    environment:
      TZ: Asia/Tokyo

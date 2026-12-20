#!/bin/sh
# Oikaze example — boot-time bootstrap, then Apache.
# DB 接続待ち → 依存確認 → マイグレーション → apache2-foreground
set -e

APP=/var/www/oikaze

# 1. vendor が無い場合（フレッシュクローンでマウントした場合など）は composer install
if [ ! -f "$APP/vendor/autoload.php" ]; then
    echo "[oikaze-docker] vendor/ not found — running composer install ..."
    (cd "$APP" && composer install)
fi

# 2. MariaDB の起動待ち（depends_on: service_healthy の保険）
echo "[oikaze-docker] waiting for MariaDB ..."
i=0
until php -r 'try { new PDO(getenv("OIKAZE_DB_DSN"), getenv("OIKAZE_DB_USER"), getenv("OIKAZE_DB_PASS")); } catch (Throwable $e) { exit(1); }' 2>/dev/null; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then
        echo "[oikaze-docker] MariaDB did not become ready — starting without migration" >&2
        break
    fi
    sleep 2
done

# 3. マイグレーション（example/migrations を example/. を起点に適用）
if [ "$i" -lt 60 ]; then
    echo "[oikaze-docker] applying migrations ..."
    (cd "$APP/example" && php "$APP/bin/oikaze" db/create) || true
    (cd "$APP/example" && php "$APP/bin/oikaze" migrate --path=migrations) \
        || echo "[oikaze-docker] migrate failed (see logs above)" >&2
fi

exec "$@"

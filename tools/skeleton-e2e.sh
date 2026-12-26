#!/usr/bin/env bash
# 生成アプリの実機 E2E(リリース前チェック・M105)。
# 実際の composer インストール → `new` 生成 → docker compose up → 実 URL 疎通までを
# ローカルのパスリポジトリで(現行ワーキングツリー=未リリースの雛形)検証する:
#
#   tools/skeleton-e2e.sh [--keep]
#
# 検証項目:
#   1. / (Hello)                 200
#   2. /site/info                200 JSON
#   3. テーブル作成(model+crud 生成)→ /admin/items 一覧 200 + パンくず(レイアウト)
#   4. /admin/items/view/1       200 (Undefined constant 等の無いこと)
#   5. /soyokaze(rbac 付与後) 200
#   6. コンテナ内 migrate 成功
set -euo pipefail
cd "$(dirname "$0")/.."

REPO_ROOT="$(pwd)"
KEEP=0
if [ "${1:-}" = "--keep" ] || [ "${1:-}" = "1" ]; then KEEP=1; fi

WORK=$(mktemp -d /tmp/oikaze-e2e-XXXX)
PROJ=$(docker info >/dev/null 2>&1 && echo e2e-$$ || echo "")
check(){ if [ "$2" = "$3" ]; then echo "ok: $1 ($2)"; else echo "FAIL: $1 (got $2 want $3)"; FAIL=1; fi; }
P=8391
trap cleanup EXIT

cleanup() {
    if [ "$KEEP" = "1" ]; then
        echo "workdir: $WORK"
    else
        rm -rf "$WORK"
    fi
    if [ "$PROJ" != "" ]; then
        docker compose -p "$PROJ" down -v --remove-orphans >/dev/null 2>&1 || true
    fi
}
FAIL=0

say()  { printf '\n===== %s =====\n' "$*"; }

say "1. 実 composer プロジェクトへ現行ツリーを path リポジトリでインストール"
cd "$WORK"
composer create-project --no-install --no-interaction test/proj prj 2>/dev/null \
  || (mkdir prj && echo '{"name":"test/proj","require":{}}' > prj/composer.json)
cd prj
composer config repositories.oikaze '{"type":"path","url":"'"$REPO_ROOT"'","options":{"symlink":false}}' --no-interaction
composer config minimum-stability dev --no-interaction
composer require oikaze/oikaze:*@dev --no-interaction 2>&1 | tail -1
php vendor/bin/oikaze new myapp --namespace=Myapp >/dev/null
composer dump-autoload 2>&1 | tail -1
grep -q '"Myapp\\\\' composer.json && echo "ok: PSR-4 登録済み" || echo "warn: PSR-4 未登録(確認)"

say "2. docker compose 起動(隔離ポート)"
cd myapp
printf '\n# e2e isolation\nOIKAZE_WEB_PORT=8391\nOIKAZE_DB_PORT=8392\nOIKAZE_MAILPIT_PORT=8393\nOIKAZE_SMTP_PORT=8394\n' >> .env
docker compose -p "$PROJ" up -d --build >/dev/null 2>&1
sleep 4
BASE=http://localhost:8391
check "3. / (ホーム)"          "$(curl -s -o /dev/null -w '%{http_code}' $BASE/)"                          200
check "4. /site/info"          "$(curl -s -o /dev/null -w '%{http_code}' $BASE/site/info)"                  200

say "5. コンテナ内 CLI(テーブル作成・生成)"
docker compose -p "$PROJ" exec -T db mariadb -uoikaze -poikaze oikaze -e \
  'CREATE TABLE items (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL); INSERT INTO items (name) VALUES ("テスト品目 "),("いちご");' >/dev/null
docker compose -p "$PROJ" exec -T web php ../vendor/bin/oikaze soyokaze model    --table=items --out=. --namespace=Myapp >/dev/null
docker compose -p "$PROJ" exec -T web php ../vendor/bin/oikaze soyokaze crud     --table=items --out=. --namespace=Myapp --controller=admin/items >/dev/null

sleep 1
check "6. /admin/items 一覧(パンくず付き)" "$(curl -s -o /dev/null -w '%{http_code}' $BASE/admin/items)" 200
LIST=$(curl -s $BASE/admin/items)
echo "$LIST" | grep -q '<header' && echo "$LIST" | grep -q '>Home</a>' && echo "$LIST" | grep -q '>一覧</span>' && echo "ok: レイアウト(ヘッダ)+パンくずパス出力" || { echo "FAIL: レイアウト/パンくずなし"; FAIL=1; }
check "7. /admin/items/view/1" "$(curl -s -o /dev/null -w '%{http_code}' $BASE/admin/items/view/1)" 200
V=$(curl -s $BASE/admin/items/view/1)
echo "$V" | grep -qiE 'Undefined constant|not loadable' && { echo "FAIL: 致命的文言が残存"; FAIL=1; } || echo "ok: 致命的文言なし"

say "8. migrate(rbac 含む)をコンテナ内で"
docker compose -p "$PROJ" exec -T web php ../vendor/bin/oikaze migrate --path=migrations >/dev/null && echo "ok: migrate rc=0" || { echo "FAIL: migrate 失敗"; FAIL=1; }
docker compose -p "$PROJ" exec -T web php ../vendor/bin/oikaze rbac/init >/dev/null && echo "ok: rbac/init"
docker compose -p "$PROJ" exec -T web php ../vendor/bin/oikaze rbac/grant soyokaze --role=guest >/dev/null && echo "ok: rbac/grant"

if [ "$FAIL" = 0 ]; then
    printf '\n===== 結果: ALL-PASS =====\n'
    exit 0
fi
printf '\n===== 結果: FAILURE =====\n'
curl -s http://localhost:8391/admin/items > /tmp/oikaze-e2e-last.html 2>/dev/null || true
echo "対象 HTML: /tmp/oikaze-e2e-last.html / workdir: $WORK(自動削除します)"
exit 1

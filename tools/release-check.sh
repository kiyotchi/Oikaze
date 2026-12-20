#!/usr/bin/env bash
# Oikaze リリースチェックリスト自動化(ローカル用)。
# CI の archive-check ジョブと同じ検査をローカルで回す:
#   tools/release-check.sh [--keep]          # --keep で一時ディレクトリを残す
set -euo pipefail
cd "$(dirname "$0")/.."

KEEP=0
if [ "${1:-}" = "--keep" ]; then KEEP=1; fi

WORK=$(mktemp -d /tmp/oikaze-release-XXXX)
trap '[ "$KEEP" = "1" ] && echo "workdir: $WORK" || rm -rf "$WORK"' EXIT
PKG="$WORK/pkg"
REPO="$WORK/repo/oikaze/oikaze"
APP="$WORK/app"

echo "== 1. composer validate --strict"
composer validate --strict

echo "== 2. composer audit"
composer audit

echo "== 3. PHPUnit + PHPStan"
composer test
composer analyse

echo "== 4. build dist archive"
composer archive --format=zip --no-interaction -q
ZIP=$(ls oikaze-*.zip | head -1)
echo "   archive: $ZIP"

echo "== 5. archive contents check"
php -r '
$z = new ZipArchive();
$z->open($argv[1]);
$files = [];
for ($i = 0; $i < $z->numFiles; $i++) $files[] = $z->getNameIndex($i);
$required = ["bin/oikaze", "CHANGELOG.md", "LICENSE", "README.md", "assets/spa/oikaze-spa.js"];
$mustPrefixes = ["templates/soyokaze/"];
$forbidden = "#^tests/|^example/|^document/|^guide/|^Oikaze-docker|^tools/|github|^composer\.lock$|^phpunit\.xml$|^phpstan\.neon$|^\.DS_Store#";
$fail = 0;
foreach ($required as $r) {
    if (!in_array($r, $files) && !array_filter($files, fn($f) => str_starts_with($f, $r))) {
        echo "MISSING: $r\n"; $fail = 1;
    }
}
foreach ($mustPrefixes as $p) {
    if (!array_filter($files, fn($f) => str_starts_with($f, $p))) {
        echo "MISSING: $p*\n"; $fail = 1;
    }
}
$bad = array_filter($files, fn($f) => preg_match($forbidden, $f));
if ($bad) { echo join("\n", $bad), "\n"; $fail = 1; }
$src = count(array_filter($files, fn($f) => str_starts_with($f, "src/")));
if ($src < 200) { echo "src too small: $src\n"; $fail = 1; }
echo "entries: ", count($files), " / src: $src\n";
exit($fail);
' "$ZIP"

echo "== 6. fresh install + oikaze new smoke"
mkdir -p "$PKG" "$REPO"
php -r '$z = new ZipArchive(); $z->open($argv[1]); $z->extractTo($argv[2]);' "$ZIP" "$PKG"
cp -a "$PKG/." "$REPO/"
mkdir -p "$APP"
cd "$APP"
COMPOSER_ALLOW_SUPERUSER=1 composer init --no-interaction --name="acme/fresh-test" >/dev/null
COMPOSER_ALLOW_SUPERUSER=1 composer config repositories.oikaze path "$REPO"
COMPOSER_ALLOW_SUPERUSER=1 composer require oikaze/oikaze:@dev --no-interaction --no-progress >/dev/null
test -f vendor/bin/oikaze
./vendor/bin/oikaze new FreshApp --no-interaction >/dev/null
COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload >/dev/null
for f in $(find FreshApp -name '*.php'); do php -l "$f" >/dev/null; done

echo "== 7. generated app boots (php -S)"
cd FreshApp
php -S 127.0.0.1:8099 router.php >/dev/null 2>&1 &
SRV=$!
sleep 2
CODE=$(curl -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:8099/ || true)
INFO=$(curl -sS http://127.0.0.1:8099/site/info 2>/dev/null | head -c 120 || true)
kill $SRV 2>/dev/null || true
[ "$CODE" = "200" ] || { echo "boot failed (HTTP $CODE)"; exit 1; }
echo "   GET / = $CODE"
echo "   /site/info = $INFO"
echo ""
echo "✓ release check complete"

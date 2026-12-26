# `new` 雛形: コンテナから composer ルートの vendor を見える化(M83)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: main(M81/M82 マージ後・730 tests / PHPStan level 8 ゼロ)

## 1. 背景(ユーザー報告 2026-12-26)

composer で `oikaze/oikaze` をインストールしたプロジェクトのサブディレクトリへ
`vendor/bin/oikaze new myapp` → `cd myapp` → `docker compose up -d` すると:

```
Warning: require(/app/.././vendor/autoload.php): Failed to open stream: No such file or directory in /app/index.php on line 5
```

- **原因**: `vendorRequirePath()` が返す `'../vendor'` はホスト上では正しい
  (composer ルートの vendor)。しかし生成 compose は **アプリ配下のみを `.:/app` に
  マウント**するため、コンテナ内では `/app/../vendor` = `/vendor` が存在せず
  Fatal error。
- v1.3.0 利用者には、M82 で直したはずの「MariaDB データがホストに出ない」「.gitignore
  に `/db/data/` が無い」も未反映(未リリースの修正が main に滞留)。 → v1.4.0 で
  併せてリリースする。

## 2. 対応

### compose: vendor マウントの自動注入

`new` 生成の `docker-compose.yml` の `web.volumes` に、vendor がアプリ配下に**ない**
構成(サブディレクトリ生成)のときだけ、次の 2 行を自動追加:

```yaml
    volumes:
      - .:/app
      - ../vendor:/vendor        # フロントコントローラの require ../vendor 用
      - ../vendor:/app/vendor    # コンテナ内 CLI(vendor/bin/oikaze)用
```

- フロントコントローラの `require __DIR__ . '/../vendor/autoload.php'` はコンテナ内で
  `/app/../vendor` = `/vendor` に解決される。任意の段数の `..` は `/` で打ち止めに
  なるため `/vendor` へのマウント 1 つで解決する。
- `README`/compose ヘッダの案内は `php vendor/bin/oikaze ...`(アプリ相対)のままなので、
  同一 vendor を `/app/vendor` にもマウントしてコンテナ内 CLI をそのパスで動かす。
- アプリ == composer プロジェクトルートの場合はアプリ内に vendor がある(`.:/app` で
  見える)ため、何も追加しない(従来どおり)。
- テンプレートへは `%VENDOR_MOUNT%` プレースホルダで注入(compose ファイルは
  `@generated` なので再生成時に上書きされる前提)。

### Fixed: 生成前ディレクトリの相対パス指定で vendor パスが汚染される

**実装中の発見**。`new myapp` は myapp ディレクトリがまだ存在しない状態でパス計算を
するため `realpath()` が失敗し、`$dir` が相対のままになる。このとき最寄り composer.json
が **CWD 相対(`./composer.json`)で発見**され、`vendorRequirePath()` が
`'.././vendor'` を返す。機能上は同一パスだが:

- 生成物の require 行が `'.././vendor'`(本件ユーザー報告の
  `require(/app/.././vendor/autoload.php)` と完全一致)
- テスト(絶対パス)では再現せず、CLI 実行時のみ発生する隠れ問題

`normalizeDir()`(realpath 失敗時に CWD 基点の絶対パスへ正規化)を新設し、
`vendorRequirePath()` / `findComposerJson()` / `patchComposerJson()` の 3 箇所で
使用。`new myapp` の生成物は `'../vendor'` に正規化される。

## 3. テスト

- `NewCommandTest`:
  - サブディレクトリ生成(`testAppInSubDirectoryOfComposerProject...`)で compose に
    `../vendor:/vendor`・`../vendor:/app/vendor` が含まれること
  - ルート生成(`testAppAtComposerProjectRoot...`)で compose に `:/vendor` が**含まれない**こと
  - `testGeneratesSkeleton`(composer.json 無し・standalone)でも `../vendor:/vendor` が
    注入されること(デフォルト require パスが `../vendor` なのと整合)
  - `testRelativeAppPathBeforeCreationNormalizesVendorPath`: **まだ存在しない**アプリを
    相対パス指定(`new myapp`)で生成しても `'../vendor'` に正規化される(従来
    `'.././vendor'`)+ PSR-4 は `'myapp/'`・compose マウント正

## タスク(M83)

| ID | 内容 | 状態 |
|---|---|---|
| **M83** | `new` 雛形の compose に composer ルート vendor のコンテナマウントを自動注入(subdir 配置対応)+ 生成前相対パス指定の vendor パス正規化(`normalizeDir()`) | ✅ 完了(2026-12-26): 732 tests / 3450 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。

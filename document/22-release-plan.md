# 22. Composer 配布・リリース計画（Phase 4 / M35〜M36）

## 目的

Oikaze を完成後に **Packagist / Composer で配布可能な単一パッケージ `oikaze/oikaze`** として
リリースできる状態にする。利用者が `composer require oikaze/oikaze` だけで導入でき、
`vendor/bin/oikaze` から CLI と Soyokaze を利用し、生成アプリがそのまま動作することを保証する。

CLAUDE.md の方針どおり、当面は単一パッケージで開始し、将来必要になれば `oikaze/core` /
`oikaze/ai` 等への分割を検討する（初期リリースでは分割しない）。

想定スケジュール: Phase 2（M26〜M31）・Phase 3（M32〜M34）完了後。
M35 のパッケージ整備・CI は機能開発と並行して先行着手可能。M36 の正式リリースは全機能完了後。

---

## 現状と配布前の課題（2026-12-19 時点）

| 項目 | 現状 | 必要対応 |
|---|---|---|
| パッケージ名・ライセンス | `oikaze/oikaze`、`MIT` | `LICENSE` ファイル追加済み(2026-12-20、著作権者は `Oikaze Project` — 実名に差し替え可) |
| 実行ファイル | `bin/oikaze` はあるが `composer.json` に `"bin"` 未登録 | `"bin": ["bin/oikaze"]` を追加し `vendor/bin/oikaze` を提供 |
| bin の autoload | `require __DIR__ . '/../vendor/autoload.php'` 固定 | `$_composer_autoload_path` 優先＋フォールバックに変更（Composer proxy 対応） |
| 本番 autoload | `"Example\\": "example/"` が production autoload に混在 | `autoload-dev` へ移動 |
| 配布除外 | `.gitattributes` なし | `export-ignore` と `archive.exclude` を定義 |
| テンプレート | `templates/` は実行時に参照 | 配布 archive に必ず含める（除外しない） |
| SPA アセット | Phase 3 で追加予定 | `assets/spa/` 等も配布に含める |
| テスト/ドキュメント/デモ | リポジトリ内に存在 | 配布 archive から除外（リポジトリでは維持） |
| Git / CI | 未設定（ローカル作業） | GitHub リモート・CI・Packagist 連携を整備 |
| PHP 対応 | `>=8.2`、開発は主に 8.4/8.5 | 8.2〜8.5 の CI マトリクスで検証 |

---

## マイルストーン

| ID | テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M35** | Composer パッケージ整備・CI | `composer.json` 整備、`LICENSE`、`.gitattributes`、bin proxy 対応、CI（PHP matrix / PHPStan / test / archive 検証） | 並行可（最終確認は全機能完了後） | M |
| **M36** | リリース運用・v1.0 配布 | バージョニング、CHANGELOG、GitHub Release、Packagist 登録、fresh install 検証、サポート/セキュリティ運用 | M35, M26〜M34 完了 | M |

---

## M35: Composer パッケージ整備・CI

### 目的

`composer require oikaze/oikaze` で正しく導入できる配布物と、品質を担保する CI を整備する。

### スコープ

#### 1. `composer.json` 整備

- 基本メタデータ:
  - `"name": "oikaze/oikaze"`（Packagist での空き確認）
  - `"description"`、`"type": "library"`、`"license": "MIT"`
  - `"keywords"`（php, framework, mvc, yii2-like, tailwind, psr, orm, spa 等）
  - `"homepage"`、`"support": {"issues", "source", "docs"}`、`"authors"`
- 実行ファイル: `"bin": ["bin/oikaze"]`
- autoload:
  - production: `"Oikaze\\": "src/"` と既存 `files`（`src/Base/functions.php`、`src/Web/StaticTemplate/functions.php`）のみ
  - `Example\\` は `autoload-dev` へ移動
  - dev: `"Oikaze\\Tests\\": "tests/"`、`"Example\\": "example/"`
- 依存関係の棚卸し:
  - `require`: `php >=8.2`、`ext-pdo`、`ext-json`（暗黙依存の明示）、`ext-mbstring` 等の使用有無を確認、PSR/Nyholm/NeuronAI
  - `suggest`: 任意拡張（APCu、intl、Redis 等）を明記
  - `require-dev`: PHPUnit、PHPStan（必要なら JS テスト用は Node 任意で dev 依存にしない）
- `archive.exclude` / `.gitattributes`:
  - 除外: `tests/`、`document/`、`example/`、`.github/`、`.gitattributes`、`.gitignore`、`.editorconfig`、
    `.DS_Store`、`.phpunit.cache/`、`phpunit.xml`、`phpstan.neon`、`composer.lock`、`router.php`、`vendor/`
  - 含める: `src/`、`bin/`、`templates/`、`assets/`（SPA 等）、`composer.json`、`README.md`、`LICENSE`、
    `CHANGELOG.md`、`UPGRADING.md`（必要時）
  - `templates/` と `assets/` は実行時参照のため **export-ignore しない**
- `config`:
  - `sort-packages` 維持、必要に応じて `allow-plugins` 見直し
- `validate`:
  - `composer validate --strict` が警告ゼロで通ること

#### 2. CLI エントリポイント（`bin/oikaze`）の配布対応

- Composer 2.2+ の bin proxy が設定する `$_composer_autoload_path` を優先:
  ```php
  $autoload = $GLOBALS['_composer_autoload_path'] ?? __DIR__ . '/../vendor/autoload.php';
  require $autoload;
  ```
  - パッケージ単体実行（リポジトリ内 `bin/oikaze`）では従来どおり `../vendor/autoload.php`
  - `vendor/bin/oikaze` 経由ではアプリ側の `vendor/autoload.php` を読む
- 実行権限（`chmod +x`）を保持し、Windows でも proxy が動くことを確認
- `.env` 読み込みは実行時 CWD 基準を維持
- `TemplateLoader::frameworkTemplatesDir()` が配布先で `templates/` を指すことを検証

#### 3. ライセンス・ドキュメント

- `LICENSE`（MIT 全文、著作権者・年）
- `README.md`: 要件（PHP 8.2+）、インストール、最小クイックスタート、主要機能一覧、ドキュメントへのリンク、ライセンス
- `CHANGELOG.md`: Keep a Changelog 形式の雛形（`Unreleased` セクション）
- `SECURITY.md`: 脆弱性報告先・対応方針
- `UPGRADING.md`: 初期は雛形のみ（破壊的変更時に追記）
- `document/` はリポジトリ/ドキュメントサイトで公開し、配布 archive からは除外

#### 4. 配布物（archive）検証

- `composer archive` で zip/tar を生成し、内容を検査:
  - 含まれるべき: `src/`、`bin/oikaze`、`templates/soyokaze/...`、`assets/`、`composer.json`、`README.md`、`LICENSE`、`CHANGELOG.md`
  - 含まれてはいけない: `tests/`、`document/`、`example/`、`.git*`、`.DS_Store`、`vendor/`、`composer.lock`、`phpunit.xml`
- archive を展開した状態で `composer install --no-dev --optimize-autoloader` が成功すること

#### 5. CI（GitHub Actions）

`.github/workflows/ci.yml`:

- トリガー: `push`（main / release ブランチ）、`pull_request`
- ジョブ:
  1. **composer validate**: `composer validate --strict`
  2. **test matrix**:
     - PHP: `8.2` / `8.3` / `8.4` / `8.5`
     - `composer install --prefer-dist --no-interaction`
     - `vendor/bin/phpunit`
     - `vendor/bin/phpstan analyse --memory-limit=1G`
  3. **prefer-lowest**: PHP 8.2 + `composer update --prefer-lowest --prefer-stable` でテスト（依存下限の確保）
  4. **SPA JS tests**（M33 完了後、Node がある環境のみ）: `node --test tests/js/*.test.mjs`
  5. **archive check**: `composer archive` して内容チェック＋fresh install テスト（下記）
- キャッシュ: composer cache
- 失敗条件: PHPUnit の warning/deprecation（既存設定どおり）、PHPStan エラー、validate 警告
- カバレッジは任意（pcov/xdebug で取得し、基準は下げずに可視化のみ）

#### 6. ローカル／fresh install 検証

- 一時ディレクトリで:
  ```bash
  composer create-project --no-install ./ OikazeTest  # または path repository で require
  # repositories: [{ "type": "path", "url": "/path/to/Oikaze", "options": { "symlink": false } }]
  composer require oikaze/oikaze:^1.0
  vendor/bin/oikaze list
  vendor/bin/oikaze new App --namespace=App
  composer dump-autoload
  ```
- `vendor/bin/oikaze new` が生成したアプリで `php -S` 起動・トップ表示・`/site/info` JSON を確認
- `bin/oikaze soyokaze` 各サブコマンドとテンプレート解決が vendor 内でも動くこと
- `composer install --no-dev` で開発依存なしに動作すること

### 実装タスク

- [ ] `composer.json` のメタデータ・`bin`・autoload 整理・`archive.exclude`・依存棚卸し
- [ ] `bin/oikaze` の Composer proxy autoload 対応
- [ ] `LICENSE` / `README.md` / `CHANGELOG.md` / `SECURITY.md` / `UPGRADING.md`
- [ ] `.gitattributes`（export-ignore）整備
- [ ] `.github/workflows/ci.yml`（matrix / prefer-lowest / PHPStan / archive / fresh install）
- [ ] `composer validate --strict` と `composer archive` のローカル検証
- [ ] fresh install 検証スクリプト（CI とローカル共通化）
- [ ] テスト: 配布 archive 内容テスト、`vendor/bin/oikaze` 相当の bin 実行テスト

### 受け入れ条件

1. `composer validate --strict` が警告ゼロで通る
2. `composer archive` の内容が必要最小限（`src/`、`bin/`、`templates/`、`assets/`、メタデータ・ライセンス類）で、
   tests/docs/example/vendor/開発設定を含まない
3. 一時プロジェクトで `oikaze/oikaze` を require し、`vendor/bin/oikaze list` と `vendor/bin/oikaze new App`
   が動作し、生成アプリが起動する
4. `composer install --no-dev` の環境で CLI・Soyokaze・テンプレート・静的テンプレート・SPA ランタイム
   （M33 完了後）が動作する
5. CI が PHP 8.2〜8.5 の matrix、prefer-lowest、PHPStan level 8、PHPUnit をすべて通過する
6. `Example\\` が production autoload に含まれない

---

## M36: リリース運用・v1.0 配布

### 目的

Packagist で公開し、継続的にリリースできるバージョニング・運用手順を確立する。

### スコープ

#### 1. バージョニング・ブランチ戦略

- **Semantic Versioning**: `MAJOR.MINOR.PATCH`
  - 1.0.0 前のプレリリース: `0.x` 開発版 → `1.0.0-alpha.1` → `1.0.0-beta.1` → `1.0.0-RC.1` → `1.0.0`
  - MAJOR: 破壊的変更（Yii2 互換・PSR 契約含む）
  - MINOR: 後方互換の機能追加（新規マイルストーン等）
  - PATCH: バグ修正・セキュリティ修正
- ブランチ運用:
  - `main`: 安定版（タグ `v1.0.0` 等）
  - `develop`（または feature ブランチ + PR）: 次期開発
  - `1.x` 等のメンテナンスブランチ: 旧 MAJOR のパッチ提供
- タグ: annotated tag `vX.Y.Z`、GitHub Release はタグから作成
- 後方互換ポリシーを `UPGRADING.md` / README に明記（非推奨期間、PSR 依存の下限）

#### 2. CHANGELOG / リリースノート

- `CHANGELOG.md` を Keep a Changelog 形式で更新（Added / Changed / Fixed / Security）
- 各マイルストーンの実績は roadmap から CHANGELOG へ要約
- GitHub Release 本文は CHANGELOG の該当セクションを貼る
- 破壊的変更には移行手順を `UPGRADING.md` に記載

#### 3. Packagist 公開手順

1. GitHub に公開リポジトリ作成（`oikaze/oikaze`）、`main` push
2. Packagist にログインし `https://packagist.org/packages/submit` でリポジトリ URL を登録
3. GitHub 連携（Packagist の Auto-Update / webhook）を設定し、タグ push で自動更新されることを確認
4. パッケージ名 `oikaze/oikaze` の予約・所有権確認
5. 初回リリース後に Packagist ページのメタデータ（description / license / PHP 要件 / README）を確認
6. メンテナーアカウントの 2FA を有効化

#### 4. リリースチェックリスト

リリースごとに実行（ドキュメント `document/22-release-plan.md` のチェックリストを運用）:

- [ ] 全マイルストーンのタスク完了、roadmap の状態更新
- [ ] `composer validate --strict`
- [ ] PHPUnit 全緑（PHP 8.2〜8.5）、PHPStan level 8 エラーゼロ
- [ ] SPA JS テスト（Node あり環境）
- [ ] `composer archive` 内容確認、fresh install スモークテスト
- [ ] `CHANGELOG.md` / `UPGRADING.md` 更新
- [ ] `composer.json` のバージョン要件・依存下限確認
- [ ] タグ作成（`git tag -a vX.Y.Z -m "..."`）→ push → GitHub Release 作成
- [ ] Packagist 反映確認、`composer require oikaze/oikaze:^X.Y` を新規プロジェクトで実行
- [ ] 生成アプリ（MVC / CRUD / API / Auth / Module / SPA）のスモークテスト
- [ ] アナウンス・既存 issue のマイルストーン整理

#### 5. セキュリティ・保守運用

- `SECURITY.md`: 報告窓口（GitHub Security Advisories）、対応 SLA の目安、サポート対象バージョン
- Dependabot / Renovate で GitHub Actions・Composer 開発依存を定期更新
- CI に `composer audit`（開発依存含む）を追加し、脆弱性を検知
- セキュリティ修正はパッチリリースを優先し、CHANGELOG の `Security` に記載
- サポートポリシー: 最新 MINOR と直前 MINOR / 最新 MAJOR のバグ修正・セキュリティ対応を README に明記
- 貢献ガイド（`CONTRIBUTING.md`）、Issue/PR テンプレート、行動規範（任意）

#### 6. リリース前の品質確認（プレリリース期間）

- `1.0.0-alpha.1` / `beta` / `RC` を Packagist に公開し、`minimum-stability` を使った導入テスト
- フィードバック期間中は破壊的変更を可能な限り避け、RC 以降はバグ修正のみ
- RC で API ドキュメント・生成物・fresh install の最終確認
- 安定版 `1.0.0` 公開後、`main` を保護（PR 必須・CI 必須）

#### 7. 将来のパッケージ分割方針（参考）

- 単一パッケージ `oikaze/oikaze` を基本とする
- 分割を検討する条件: AI 依存（NeuronAI）や SPA ランタイム等の重量依存を分離したい場合、
  または独立した PSR 実装として再利用したいモジュールが明確になった場合
- 分割時は `oikaze/core` + メタパッケージ `oikaze/oikaze`（require で集約）等を検討し、
  BC を壊さない移行パスを `UPGRADING.md` に記載

### 実装タスク

- [ ] Git リポジトリ・リモート・ブランチ保護の整備
- [ ] CHANGELOG / UPGRADING / SECURITY / CONTRIBUTING / Issue・PR テンプレート
- [ ] GitHub Release 手順・タグ運用の確立
- [ ] Packagist 登録・GitHub 連携・初回プレリリース公開
- [ ] リリースチェックリストの自動化スクリプト（archive 検証・fresh install スモーク）
- [ ] プレリリース（alpha → beta → RC）のフィードバック反映
- [ ] `1.0.0` 正式リリースと fresh install 最終検証
- [ ] サポートポリシー・セキュリティ運用（Dependabot / audit）開始

### 受け入れ条件

1. Packagist に `oikaze/oikaze` が公開され、タグ push で自動更新される
2. 新規プロジェクトで `composer require oikaze/oikaze` → `vendor/bin/oikaze new` → 起動が一連で成功する
3. `v1.0.0` の GitHub Release・CHANGELOG・UPGRADING・SECURITY が整備されている
4. CI がリリースタグで全ジョブ通過し、prefer-lowest と PHP 8.2〜8.5 を満たす
5. セキュリティ報告窓口・サポート対象バージョン・更新運用が README / SECURITY に記載されている

---

## リスクと対応

| リスク | 対応 |
|---|---|
| `bin/oikaze` が vendor 配下で vendor autoload を見失う | `$_composer_autoload_path` 対応＋fresh install スモークテストを CI に常設 |
| `templates/` や `assets/` が export-ignore で消える | archive 内容検証で必須パスをホワイトリスト検査 |
| `Example\\` など開発用 autoload が本番に混入 | `autoload-dev` へ移動し、`composer install --no-dev` で検証 |
| 依存下限で壊れる | `--prefer-lowest` ジョブを必須化 |
| Packagist 登録後の取り消し不能性 | プレリリースで検証後、`1.0.0` を公開。タグの付け替えは禁止 |
| 大型依存（NeuronAI 等）が導入ハードルになる | 単一パッケージで開始し、将来の分割方針を本計画に明記 |
| セキュリティ修正の遅延 | `SECURITY.md` と Dependabot / composer audit / パッチリリース手順を整備 |

---

## 更新対象ドキュメント（実装時）

- 新規: `README.md` 整備、`LICENSE`、`CHANGELOG.md`、`SECURITY.md`、`UPGRADING.md`、`CONTRIBUTING.md`
- 既存: `document/15-roadmap.md`（Phase 4 状態）、`document/16-getting-started.md`（Composer 経由のインストール手順）
- `composer.json` / `.gitattributes` / `.github/workflows/`

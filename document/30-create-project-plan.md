# create-project 対応(M80〜M83)

作成日: 2026-12-24 / 承認: 2026-12-24(ユーザーが方式「薄型スケルトン + post-create-project-cmd」を選択)
基準状態: v1.2.0(728 tests / 3382 assertions・PHPStan level 8 ゼロ)

## 1. 背景・課題

`composer require oikaze/oikaze` でインストールすると、フレームワーク一式が `vendor/oikaze/oikaze` に収められる。現状のスケルトン生成は `bin/oikaze new`(`vendor/bin/oikaze new`)経由でのみ可能で、次の DX 課題がある。

- **第一歩が `vendor/bin` 経由**で気づきにくい(発見可能性が低い)。
- Laravel(`composer create-project laravel/laravel`)・Symfony(`composer create-project symfony/...`)に慣れた利用者が **create-project の標準体験** を期待する。
- アプリ側 `composer.json` への PSR-4 登録など、`new` 時におこなう初期化作業を利用者が認識していない場合がある。

※ 現状でも `bin/oikaze` は composer bin 登録済みで `$GLOBALS['_composer_autoload_path']` を解決する bin-proxy を備えており、`vendor/bin/oikaze new App` は動作する(`NewCommand::vendorRequirePath()` が vendor パスと最近傍 composer.json を処理)。機能はあるが「入口の分かりやすさ」が欠けている、が正確な現状である。

## 2. 方式の決定

### 採用: 薄型(Thin)スケルトン + `post-create-project-cmd`

```
composer create-project oikaze/oikaze-skeleton myapp
```

- スケルトンパッケージは **最小限のファイルのみ同梱**:
  - `composer.json`(type: project / `require: oikaze/oikaze` / `post-create-project-cmd` スクリプト)
  - `setup.php`(create-project 直後に自動実行される初期化スクリプト)
  - `README.md`(初回手順)/ `.gitignore`(生成物向け)
- `setup.php` が **本体の `NewCommand` と `TemplateLoader` を呼び出し**、`public/index.php`・`index.php`・controllers・views・assets・models・migrations・jobs・.env を生成し、最近傍 `composer.json` に PSR-4 を登録する。
- **テンプレートの単一ソースは `oikaze/oikaze` の `templates/soyokaze/new/*.tpl` のまま**。スケルトン側に実体を持たせないため、本体側改修がそのまま create-project へ反映される。

### 不採用(比較記録)

| 案 | 利点 | 却下理由 |
|---|---|---|
| フル同梱スケルトン(laravel/laravel 流) | create-project 前から全ファイルが見える・生成失敗リスクなし | 本体 `templates/` と**二重管理**になる。単一ソースを崩さない薄型で解決 |
| composer プラグイン型インストーラ | `require` しただけで自動スケルトン化 | 挙動が魔法で予測不能。既存プロジェクトへの require 時に副作用を生む恐れ |
| そのまま(ドキュメント改善のみ) | 実装コスト最小 | 発見可能性は上がるが体験差が残る |

### 補助(任意): `oikaze/installer`(M82)

```
composer global require oikaze/installer
oikaze new myapp
```

- `bin/oikaze` を PATH から直接使えるようにする薄いラッパーパッケージ(global require 用)。
- 本体コードに依存せず、内部で NewCommand を走らせるだけ。

## 3. スケルトンパッケージ設計(M80)

新規リポジトリ: `kiyotchi/Oikaze-skeleton`(Packagist: `oikaze/oikaze-skeleton`)。

```
Oikaze-skeleton/
├─ composer.json     ← type: project, require: oikaze/oikaze(*バージョン一致),
│                       scripts.post-create-project-cmd: "@php setup.php"
├─ setup.php         ← vendor/autoload.php → NewCommand('.','--force') → 後処理表示
├─ README.md         ← create-project 手順・次のステップ(migrate / serve)
└─ .gitignore        ← vendor/ runtime/ node_modules/ .env
```

`setup.php` の要件:

1. `require __DIR__.'/vendor/autoload.php'`
2. `Env::load('.env')` は不要な点に注意(生成側で .env テンプレートを配置する)
3. `(new NewCommand())->run(['.', '--force'])` を実行(失敗時は exit code を透過して create-project を失敗させる)
4. 成功時、`public/index.php` が DocumentRoot であること・`bin/oikaze`(`vendor/bin/oikaze`)の主要コマンド一覧を標準出力に表示

事前確認(実装時):
- `NewCommand` の `--force` 指定時に既存ファイルを上書きして問題がないことを確認(スケルトンは composer.json・setup.php・README・.gitignore のみで衝突しない想定)。
- `NewCommand` が生成する `composer.json` への PSR-4 登録は「最近傍 composer.json」がスケルトン本体(ルート)を指す。**ルート composer.json に PSR-4 追加は create-project 後の利用者がコミットする初期状態として正当**。
- Packagist 登録(`oikaze/oikaze-skeleton` の submit)はユーザー操作が必須。実装 PR で手順を併記する。

## 4. 本体側の補助(M81)

- **composer 併置環境での `new` のテスト**: `$GLOBALS['_composer_autoload_path']` を設定した bin-proxy 経由実行と `NewCommand::vendorRequirePath()` の vendor パス解決を検証するユニットテストを追加(`tests/Unit/Console/NewCommandComposerLayoutTest.php`)。
- `new .`(カレントディレクトリ指定)の正常系テスト(生成物一式・PSR-4 登録・上書き)が未整備なら補完。
- 変更は本体コードへの最小限に留める(スケルトン側の要件を満たせない場合のみ)。

## 5. ドキュメント(M83)

- **guide**: スタートアップページのトップ手順を `composer create-project oikaze/oikaze-skeleton` に変更(既存の require + `vendor/bin/oikaze new` 手順は下位手順として残す)。
- **self-document/index.html**: quickstart 部分の同修正。
- **CHANGELOG.md / UPGRADING.md**: 追加。
- `doc/build-guide --strict`・`doc/class-list` 再ビルド(生成物もコミット)。

## 6. リリース

- 本体に新機能を含まないスケルトンの初出のみ(v1.x に影響なし)。ただし guide は v1.3.0 相当で記載。
- スケルトン初版 + Packagist submit 後に本体側 guide をマージする順序に注意(**スケルトンが Packagist に存在しない状態で手順を表記しない**)。

## タスク一覧(M80〜M83)

| ID | 内容 | 状態 |
|---|---|---|
| **M80** | `oikaze/oikaze-skeleton` 新規パッケージを作成(type: project・薄型・post-create-project-cmd)+ Packagist submit 手順 | 📝 計画(未着手) |
| **M81** | 本体側補助: composer 併置レイアウト(composer bin proxy・vendorRequirePath)のテスト整備 + `new .` 正常系テスト | 📝 計画(未着手) |
| **M82** | (任意) `oikaze/installer` global コマンドパッケージ | 📝 計画(未着手) |
| **M83** | guide スタートアップ・self-document・CHANGELOG/UPGRADING 更新 + 生成物再ビルド | 📝 計画(未着手) |

- 推奨着手順: **M81 → M80 → M82(任意) → M83**。M81 を先に済ませ、スケルトンが依赖する本体側挙動を担保してからスケルトンを作る。
- 品質基準は既存と同一(全テスト緑 + PHPStan level 8 ゼロ)。完了時はロードマップ表と INDEX.md へ記録。

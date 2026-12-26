# Changelog

All notable changes to the `oikaze/oikaze` package will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

### Fixed
- Docs: **クラスリファレンス Markdown をクラス単位の詳細 `.md` に拡張(M107)** —
  namespace 概要の `.md`(従来)に加え、**`class-reference/<Namespace>/<Class>.md`**
  (クラス宣言・namespace・定数/プロパティ/メソッドの表)を生成
  (`Db/Connection.md` 等・HTML 版と同一の抽出条件)。`index.md` は
  `<Namespace>/index.md` 経由の 2 階層参照に(未存在アンカーへのリンクを解消)


### Added
- Docs/Console: **クラスリファレンスの Markdown 版(M106/M107)** — `doc/class-list` が
  HTML 版に加えて `guide/class-reference/index.md` と namespace 毎の `.md` も
  生成(GitHub 上からそのまま読める)。公式サイトのリファレンス リンクを
  **Markdown 版**へ変更(HTML 版は同フォルダ併存)。さらに
  **class-reference/<Namespace>/<Class>.md**(クラス宣言・定数/プロパティ/メソッド表、
  HTML 版と同一の抽出条件)を生成する **3 階層構成**(M107・590 リンク全検証 broken 0)


## [v1.4.14] - 2026-12-26

**M104〜M105 生成物の `%SINGULAR%` 未引用バグ修正 + 実機 E2E(tools/skeleton-e2e.sh)整備。758 tests / 3582 assertions・PHPStan level 8 ゼロ・実機 E2E ALL-PASS。**

### Added
- Tools: **`tools/skeleton-e2e.sh`(生成アプリの実機 E2E・リリース前チェック)(M105)** が
  本バージョンに同梱詳細は v1.4.13 セクション下の M105 エントリ群を参照。
  (実機検証: `/`・`/site/info`・生成 crud 一覧/詳細・レイアウト/パンくず・migrate/rbac ALL-PASS)

### Fixed
- Soyokaze: **生成 crud の breadcrumbs/タイトルで未引用クラス定数になる問題(M104)** —
  `%SINGULAR%` を生文字列で展開していたため PHP 定数評価になり 500。

## [v1.4.13] - 2026-12-26

**M102〜M103 crud ラベルキー/タイトル整備 + 雛形アプリのブループリント風デザイン刷新。758 tests / 3582 assertions・PHPStan level 8 ゼロ。**

### Added
- Tools: **`tools/skeleton-e2e.sh`(生成アプリの実機 E2E・リリース前チェック)(M105)** —
  現行ワーキングツリーを composer path リポジトリ(symlink: false・実コピー)で
  実プロジェクトにインストール → `new` 生成 → `docker compose up -d --build` →
  実 URL(`/`・`/site/info`・生成 crud の一覧/詳細・レイアウト/パンくず)と
  コンテナ内 CLI(model/crud/migrate/rbac init+grant)を検証。**リリース前の
  生成物検証を標準手順化する**

### Fixed
- Console: **CLI `soyokaze crud` のモデル解決を UI 同等に(M105)** — `--table` からの
  命名規約解決(`model-namespace`/短い `--model`/`namespace` に対応)+ M94 と同じ
  require フォールバック + **`--controller=admin/items`(M95/M96 相当)を CLI にも通す**
  (生成物の dir/ROUTE は UI と同一)


### Fixed
- Soyokaze: **生成 crud の breadcrumbs/タイトルで未引用クラス定数になる問題(M104)** —
  `%SINGULAR%` を生文字列で展開していたため、view アクションの
  `%SINGULAR% => null`・`setTitle(%SINGULAR%)` が **PHP 定数として評価**され
  「Undefined constant "Myapp\\controllers\\Admin\\Post"」の 500 に。
  `var_export()`(文字列リテラル)による展開に修正(M97 以降の controller/URL 明示指定と
 併用ケースで発覚)


### Added
- Soyokaze/Web: **雛形アプリのデザイン刷新(ブループリント風)(M103)** —
  `layouts/main.php` を刷新(Tailwind browser CDN + Google Fonts(Fraunces/IBM Plex Mono/
  Zen Kaku Gothic New) + 方眼グリッド背景 + crop mark + ヘッダ Nav(ブランド +
  SIGN IN/OUT)+ mono パンくずパス + flash のアクセントバー + footer)。crud の
  index/view/create/edit も**ページヘッダ(kicker + display タイトル)+ パネル +
  reveal アニメーション**に刷新(AppAsset 備え付けの**ビルド済み CSS に依存せず**
  CDN で常にフルスタイルが効く。production は `asset/build` のコンパイル運用可)

## [v1.4.12] - 2026-12-26

**M102 crud ラベルキー統一 + head() 二重 title 解消。758 tests / 3582 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Web/Soyokaze: **パンくず/タイトルのラベルキーを登録済み `crud.index` に統一(M102)** —
  M101 でコントローラー側に追加したタイトル/パンくずが未登録キー `crud.list` を
  参照し、表示が生キー(`crud.list`)になっていた。登録済み `crud.index` へ統一
- Web/View: **`View::head()` がタイトル無しでもアプリ名の `<title>` を出力** —
  layout と head() の二重 `<title>` を解消(head() 単一ソース化)

## [v1.4.11] - 2026-12-26

**M101 生成 crud が main レイアウト+パンくず+タイトル付きで描画。758 tests / 3582 assertions・PHPStan level 8 ゼロ。**

### Added
- Web/Soyokaze: **生成 crud がレイアウト(main)+パンくず+タイトル付きで描画(M101)** —
  `Controller` に **`$breadcrumbs`** プロパティ(layout へ自動渡し・`params['breadcrumbs']`
  でも上書き可、 Yii 相当)を追加し、生成 crud コントローラーは index/view で
  パンくず(`Home` → 一覧 → 詳細)+ `$view->setTitle()` でページタイトルを設定。
  雛形の `layouts/main.php` を刷新(サイト Nav + パンくず + flash 自動表示 +
  スケルトンの footer)・コントローラーは **`$layout = 'main'`** を明示
  (コントローラー単位での切替・null でレイアウト無しは自由。Layout ファイルが無い
  環境ではコンテンツのみの後退挙動で 404 にしない)

## [v1.4.10] - 2026-12-26

> 補足: 直前に誤って \`v1.5.0\` タグを先行 push していたため削除し、同内容を
> 本 \`v1.4.10\` としてリリースし直しました(Packagist 上の v1.5.0 は解除済み)。

**M100 ActiveRecord 共有接続の自動配線(Connection コンポーネント → setDb)。757 tests / 3578 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Web/Db: **ActiveRecord 共有接続の自動配線(M100)** — `Connection` コンポーネントを
  登録しているだけで `Application` 構築時に `ActiveRecord::setDb()` へ自動配線する
  (Yii2 の `db` コンポーネント相当)。生成モデル/ActiveRecord 系の `find()` が
  「set the default connection via setDb()」500 にならない

## [v1.4.9] - 2026-12-26

**M99 out='.' 時の namespace 推定修正(autowire GeneratorHub の構成置換含む)。756 tests / 3576 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Soyokaze: **out='.' 時の namespace 推定(`.\models` になる問題)(M99)** —
  `dryRun()` 側にも残っていた appNamespace のインライン推定(→ basename('.') = '.')
  を共有リゾルバ(`appNamespaceFromArgs()`)へ統一。`out='.'` では
  `namespace` 設定を優先し、無い場合は CWD のディレクトリ名から解決する。
  `UiController::hub()` は**構成なしで autowire された GeneratorHub**
  (アプリを container 経由で解決した場合にも生じる)を置き換えて
  アプリ構成(namespace 等)を渡すようにした(M98 の config 引渡しは
  autowire インスタンスに効いていなかった)

## [v1.4.8] - 2026-12-26

**M98 生成 out 既定の相対化(myapp/myapp 二重配置の解消)。755 tests / 3573 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Soyokaze/Web: **生成 out の既定値が雛形名を返し二重ディレクトリになる問題(M98)** —
  `defaultOut()` はアプリルートの**名前**('myapp')を返していたが、out は CWD 相対
  パスとして解決されるため、アプリ CWD で生成すると `myapp/myapp/controllers/...` の
  ように二重に配置された(PSR-4 から外れて 404 の原因)。
  **CWD==アプリルートなら `.`**・下位なら相対パスを返すよう修正。
  あわせて `UiController::hub()` がアプリの controllerNamespace/viewPath を
  GeneratorHub へ渡す(out='.' でも namespace 解決が正しくなる)

## [v1.4.7] - 2026-12-26

**M96〜M97 crud URL のサブディレクトリ(admin/messages)+ 明示コントローラー名は入力そのまま。754 tests / 3571 assertions・PHPStan level 8 ゼロ。**

### Changed
- Soyokaze: **crud のコントローラー名は明示指定をそのまま使用(M97)** —
  controller 名を指定した場合、**入力をそのまま**(plural 化しない)採用:
  `post` → `PostController` + `/post`・`admin/posts` → admin/ 配下
  `PostsController` + `/admin/posts`。テーブル名からの自動決定(空欄時)は従来
  どおり複数形を維持。SearchModel/ラベル名は引き続きテーブル由来


### Added
- Soyokaze/Base: **UrlResolver のサブディレクトリ コントローラー(M96)** —
  `/admin/messages` が `controllers/admin/MessagesController`
  (namespace `...\controllers\admin`)に解決される。深い区分から実在する
  クラスのみで解決(既存 flat ルートを壊さない)+ crud 生成も
  **サブディレクトリ対応**(コントローラーは `controllers/Admin/`、view は
  `views/admin/messages/`、ROUTE は `/admin/messages`)
- Base: **`Inflector::pluralize` 冪等化** — 既に複数形(posts 等・単一 s 終端・
  `us`/`ss` は除く)はそのまま返す。crud のコントローラー名に `posts` を入れても
  `PostsesController` にならない(addresses/statuses の従来挙動は維持)

## [v1.4.6] - 2026-12-26

**M95 crud モデル namespace 推定修正 + コントローラー名(URL)指定。753 tests / 3567 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Soyokaze: **crud のモデル解決が短名でも namespace を誤る問題(M95)** —
  `resolveModel()` が短いクラス名を `App\models` 固定既定で接続していたため、
  out から推定した `Myapp\models`(等)の実在するクラスでも `not loadable` と
  なっていた。namespace 推定を共有化(`appNamespaceFromArgs()` / `modelNamespaceFromArgs()`)
  し、`--model-namespace` 未指定でも out・namespace から正しく解決

### Added
- Soyokaze/Web: **crud のコントローラー名(=URL)指定(M95)** — crud フォームに
  **Controller name / URL フィールド**を追加。`posts` 等を指定すると
  `PostsController` + `/posts` の URL で生成(空欄は従来どおりテーブル名由来)。
  `CrudGenerator::generate($modelClass, ?string $controllerName)` / CLI の
  `soyokaze crud --controller=posts` も同じ経路

## [v1.4.5] - 2026-12-26

**M92〜M94 Soyokaze UI の生成フロー改善(apply 結果ページ・model クラス名指定・dump-autoload 前でも crud 続行)。751 tests / 3563 assertions・PHPStan level 8 ゼロ。**

### Added
- Soyokaze: **モデル未反映でも crud が続行(M94)** — model クラスが composer autoload に
  未登録(生成直後の `dump-autoload` 前でも)、model-namespace の慣用的な所在
  (`./models`・`<out>/models`)にファイルが在れば**直接 require_once して解決**する
  (`GeneratorHub::requireModelFile()`)。「既に存在するクラスを crud で指定しても
  not loadable」となる問題を解消(CLI の soyokaze crud も同様)


### Added
- Soyokaze/Web: **model 生成のクラス名指定(M93)** — model フォームに **"Model class"
  フィールド**を追加(crud 同様)。短いクラス名(`MessageV2` 等)で、
  `model-namespace` 配下にその名前で生成(同じテーブルで複数モデルの運用向け)。
  空欄なら従来どおり table 名から命名規約で決定。不正なクラス名は 400 + ヒント
  (`Message\\Draft` 等 namespace を含む指定は不可 — namespace は model-namespace が担当)。
  `ModelGenerator::generate()` に `$classOverride` 引数・`resolveClassName()` を追加
- Soyokaze/Web: **apply の結果ページ(M92)** — Web UI(`Accept: text/html`)からの
  適用が**生 JSON ではなく結果ページ**(書き込んだファイル一覧 + `composer dump-autoload`
  の案内 + 再生成導線)を返す。API クライアント(`Accept: application/json`)は
  従来どおりの JSON 応答

## [v1.4.4] - 2026-12-26

**M91 Soyokaze 生成の事前チェック + crud のモデル明示指定 + TemplateLoader 強化。746 tests / 3545 assertions・PHPStan level 8 ゼロ。**

### Added
- Soyokaze/Web: **生成フォームの事前チェック + モデル明示指定(M91)** —
  crud/api/form でモデル未生成の場合、500 ではなく **400 + 実行コマンド例のヒント**
  を返す(`resolveModel()` のエラー文言を拡充)。crud フォームに **"Model class"
  フィールド**を追加(短いクラス名は model-namespace 配下で解決 — 同じテーブルで
  複数モデルの運用向け)。
- Soyokaze: `TemplateLoader` を強化 — `new TemplateLoader()`(引数なし)が
  searchDirs 空で `Searched: .` になる事故を防止(未指定 = `default()` と同じ解決)。
  table のセレクトボックスからフレームワーク管理テーブル(`auth_*`・`migration`・
  `queue_job`・`session`)を除外

## [v1.4.3] - 2026-12-26

**M90 マイグレーション Column API の Yii2 相当完成(comment → Soyokaze ラベル自動化)。743 tests / 3538 assertions・PHPStan level 8 ゼロ。**

### Added
- Db: **マイグレーション Column API の Yii2 相当完成(M90)** — `Column` に
  `comment()`(MySQL: inline `COMMENT '…'`, PostgreSQL: `COMMENT ON COLUMN` 別文,
  SQLite: 無視)・`unsigned()`(MySQL のみ)・`null()`・`append($raw)`・`after($col)`
  (MySQL の `ADD COLUMN ... AFTER`)を追加。型ビルダーも
  `smallInteger()/double()/money()/binary()/timestamp()/char()/int()`(integer 別名)を追加し、
  `addColumn`(単数)・`dropIndex` ファサードを新設。`soyokaze model/crud` の
  `--labels-from-comments`(既定 on)と合流し、**マイグレーションのコメント →
  attributeLabels 自動化**が MariaDB でも動く(guide 19 章に comment/ラベル節を追記)

## [v1.4.2] - 2026-12-26

**M85〜M89: 雛形コンテナ/DB 対応(MariaDB 公開・.htaccess)+ Soyokaze Web UI の刷新(有効化手順化・テンプレート修正・Tailwind 再デザイン・form introspection)。741 tests / 3524 assertions・PHPStan level 8 ゼロ。**

### Fixed
- Console: **`new` 雛形: MariaDB をホスト側に既定公開 + ホストポートの `.env` 変数化
  (M85)** — 生成 compose では 3306 公開がコメント化されており、生成物をそのまま
  `docker compose up` してもホスト(DBeaver/TablePlus 等)から DB に接続できなかった。
  db を `"${OIKAZE_DB_PORT:-3306}:3306"` で既定公開し、web/Mailpit/SMTP も
  `OIKAZE_WEB_PORT` / `OIKAZE_MAILPIT_PORT` / `OIKAZE_SMTP_PORT` で変更可能に
  (compose は同ディレクトリの `.env` を自動読込するため衝突時に yaml 編集不要)。
  `.env` にポート節を追加、README に MariaDB 接続情報(`localhost:3306`)を追記。
  実機 E2E(v1.4.1 vendor 生成物): `.env` で 4 ポート指定 → マッピング/接続確認・
  上書きなし時は既定値(`docker compose config`)を確認

### Added
- Console/Auth: **`rbac/grant` コマンド(M86)** — RBAC テーブル(`rbac/init` 実行済み)への
  権限付与をワンコマンド化: `rbac/grant soyokaze --role=guest`(guest ロールは未作成なら
  自動作成・ロール/権限も不足分を自動作成)・`rbac/grant soyokaze --user=<id>`(直接
  assign)。使用ミスは用法表示 + exit 2。`oikaze new` 雛形の front controller は
  `AuthManager`(DbAuthManager)を既定配線するように変更(guest へ付与すれば即 UI 利用可)
- Console: **`oikaze new` 雛形 README の Soyokaze Web UI 節を手順化(M86)** — 生成後に
  `.env` フラグ → `rbac/init` + `rbac/grant soyokaze --role=guest` → アクセス →
  `composer dump-autoload` の 4 ステップでたどれるよう書き直し(DBeaver での確認先と
  403 時の切り分けを追記)。guide 利用ガイド 13 章も同様に更新

### Added
- Console: **`migrate/create`・`migrate --up=N`・`migrate --history`(M87)** —
  マイグレーションの個別操作を CLI に追加。`migrate/create --name=create_posts` で
  `migrations/M<12桁時刻>_<名前>.php` の雛形を生成(`soyokaze migration` と同一テンプレート・
  既存時は skip・`--force` で上書き)。`--up=N` で未適用のうち N 件だけ適用
  (`Migrator::up()` に limit 引数)。`--history` で適用済み/未適用の一覧表示。
  さらに位置引数の **バージョン指定 up**(`migrate <バージョン>`=そのバージョンまで
  適用・省略形は一意な前方一致)と **`--down-to=<バージョン>`**(対象より新しい適用を
  巻き戻し)を追加。従来の `--down=N` は維持。テスト(MigrateCommandTest 5 件)
- Docs: **マイグレーション専用ガイド(guide 利用ガイド 19 章)を新設(M87)** —
  コマンド一覧・雛形作成・**ファイルの書き方**(命名規約・クラス名=ファイル名・
  名前空間なし・リネーム/編集の制約)・API 一覧・実行・モデル/CRUD 連携を
  1 ページに完結化。目次にも追加

### Added
- Soyokaze/Web: **Soyokaze Web UI(`/soyokaze`)のデザイン刷新(M88)** — 生成テンプレートが
  `<html>` シェル無しのフラグメント出力だったため **Tailwind CDN が読み込めず、
  クラスだけ並んだ無スタイルのページ**になっていた(「見た目がしょぼい」の根本原因)。
  一覧/フォーム/プレビュー を完全ドキュメント(`@tailwindcss/browser@4` + Google Fonts)にし、
  製図用紙ブループリント風(方眼グリッド + crop mark + IBM Plex Mono ラベル + Fraunces
  ロゴ)へ刷新。カードの staggered reveal・ホバーのアクセントバー・差分 +/- 着色・
  選択ファイル数カウンタ・モバイル対応。URL/パラメータ/CSRF/テスト期待値は不変

### Added
- Soyokaze/Web: **Soyokaze UI フォームの introspection(M89)** — `table` フィールドを
  DB テーブル一覧の**セレクトボックス**に(`Connection::getSchema()->getTableNames()`;
  未配線・例外時はテキスト入力へフォールバック)。`out`(出力先)は
  `controllerNamespace` + `viewPath` から**自動判定**(雛形なら `myapp` 等のアプリ
  ルート名が既定値に。推定不能な環境は従来どおり `app`)。プレビュー/apply の
  POST 形式・CLI(`soyokaze` コマンド)経路は不変

### Fixed
- Soyokaze/Web: **Soyokaze UI の form/preview 画面が 500(`Class "Html" not found`)(M86)** —
  v1.4.1 の `templates/soyokaze/ui/form.tpl`・`preview.tpl` に `use \Oikaze\Web\Html;`
  が無く、一覧(`/soyokaze`)以外の全画面が 500 になる。import を追加し、`GET
  /soyokaze/form/model` が 200 で描画される HTTP テストを追加(SoyokazeUiTest・
  従来は一覧のみテストしていた)

## [v1.4.1] - 2026-12-26

**M84: `new` 雛形の composer サブディレクトリ配置コンテナ修正 + Apache クリーン URL。732 tests / 3463 assertions・PHPStan level 8 ゼロ。**

### Added
- Console: **`new` 雛形: `public/.htaccess`(Apache クリーン URL)(M84)** — 実在
  ファイル/ディレクトリは mod_rewrite で直配信し、残りをフロントコントローラ
  (`public/index.php`)へ送るテンプレートを追加。`php -S` 用の `router.php` と同等
  挙動。README に「デプロイ(Apache)」節(`public/` を DocumentRoot に・
  `AllowOverride All`)と構成表の `.htaccess` 行を追加

### Fixed
- Console: **`new` 雛形: composer サブディレクトリ配置のコンテナ内 404(M84)** —
  M83 の vendor 単体マウントでは不十分だった: composer autoload の相対 PSR-4
  (`"Myapp\\": "myapp/"`)は vendor の親ディレクトリ基準として autoload_psr4.php に
  書かれ、実行時 baseDir は autoload ファイルの位置から導出されるため、`/vendor` への
  マウントでは `/myapp/...` を autoload できず `Unable to resolve controller for path '/"`
  で 404 になっていた。サブディレクトリ配置のときは **composer ルート全体を `/app` に
  マウント**し、`working_dir: /app/<アプリ相対パス>` にするホスト/コンテナの
  レイアウトミラー方式へ変更(M83 の `../vendor:/vendor`・`../vendor:/app/vendor` は
  廃止)。コンテナ内 CLI は `php ../vendor/bin/oikaze`(ホストと同一の相対パス)。
  `container_name` 固定(oikaze-app-web 等)も廃止しプロジェクト名ベースの自動命名へ
  (複数プロジェクトでの衝突回避)。Packagist v1.4.0 vendor + 実機
  `docker compose up` → `/`・`/site/index`・`/site/info`(JSON)200・未知パス
  404・コンテナ内 CLI(migrate 含む)を curl で確認

## [v1.4.0] - 2026-12-26

**M81〜M83 Soyokaze Web UI 配線 + `new` 雛形の Docker/composer 対応修正。729 tests / 3422 assertions・PHPStan level 8 ゼロ。**

### Added
- Console: **`new` 雛形の docker compose 改訂(M82)** — MariaDB を既定構成にして
  データをホストに永続化(`./db/data:/var/lib/mysql`・`./db/conf:/etc/mysql/conf.d`・
  `./db/init:/docker-entrypoint-initdb.d`)。web は `build: ./docker/php` の
  pdo_mysql 有効化イメージ(Dockerfile を生成)、DSN は
  `mysql:host=db;dbname=oikaze`。SQLite 切替手順・`3306` ポート公開はコメントで案内。
  `.gitignore` に `/db/data/` 追加。README の Docker 手順(`up -d --build`・
  `docker compose exec web ... migrate --path=migrations`)を更新
- Console/Soyokaze: **Soyokaze Web UI の雛形配線 + ドキュメント(M81)** — `oikaze new` 生成の
  フロントコントローラに `classMap`(`'soyokaze' => UiController::class`)・`UiAccess`
  ミドルウェア・`Connection` コンポーネント(`OIKAZE_DB_DSN` 系の環境変数から構築)を
  追加。`UiAccess` は既定 403 のままなので挙動は不変(有効化は `OIKAZE_ENABLE_UI=true`
  + `OIKAZE_DEBUG=true`)。生成 README に「Soyokaze Web UI」節、利用ガイド 13 章に
  「Web UI(/soyokaze)」節(有効化条件・配線例・preview/apply の流れ)を新設。
  `UiAccess` ミドルウェアの実 E2E(Packagist から実インストールした雛形で動作確認)を追加

### Fixed
- Console: **`new` 雛形: 生成前の相対パス指定でも vendor パスを正規化(M83)** —
  `oikaze new myapp`(myapp ディレクトリ生成前)では `realpath()` が失敗して
  パスが相対のままになり、最寄り composer.json が CWD 相対で発見されるため
  require パスが `'.././vendor'` になっていた(ホスト上は動作するが生成物が汚く、
  `require(/app/.././vendor/autoload.php)` として表れる問題の一部)。生成時に絶対パスへ
  正規化(`normalizeDir()`)し、`'../vendor'` を出す。PSR-4 パッチも同様に正規化
- Console: **`new` 雛形の docker compose(composer サブディレクトリ配置)(M83)** —
  composer プロジェクト配下のサブディレクトリに `oikaze new myapp` → `cd myapp` →
  `docker compose up` すると、コンテナがアプリ配下のみ(`.:/app`)をマウントするため
  `require(/app/../vendor/autoload.php)` が解決できず Fatal error になっていた。
  vendor がアプリ配下にない構成(サブディレクトリ生成)のときだけ、生成 compose の
  `web.volumes` に `../vendor:/vendor`(フロントコントローラの require 用)と
  `../vendor:/app/vendor`(コンテナ内 CLI `php vendor/bin/oikaze` 用)を自動注入。
  アプリ == プロジェクトルートでは従来どおり追記なし
- Console: **`new` 雛形の vendor パス(M82)** — アプリルートが composer プロジェクト
  ルート自身のとき(composer プロジェクト直下への `new .` 等)、フロントコントローラが
  誤った `'../vendor'` を参照して `require(/app/../vendor/autoload.php)` で
  Fatal error になっていた。vendor がアプリ内にある場合は相対パス(`'vendor'`)を返すよう
  修正。`patchComposerJson()` もアプリ基点で最寄り composer.json を探し、ルート配置の
  PSR-4 は `'./'` で登録。docker compose 併用時の起動不能を解消
- Soyokaze: **`UiAccess` をパススコープ化(M81)** — `process()` が無効時に
  `/soyokaze` 以外のすべてのリクエスト(ホームページ含む)を 403 にしていたため、
  ミドルウェアをグローバル配線した雛形が丸ごと死ぬ問題を修正。ガード対象は
  `/soyokaze` 配下(pretty URL と `?r=` の両形式)のみ。既存の `/soyokaze` ガード挙動・
  RBAC fail-closed は変更なし。テスト追加(RbacAccessTest::testUiAccessIgnoresNonSoyokazePaths)

## [v1.3.0] - 2026-12-24

**M80 `new` 雛形の充実(README/.gitignore/docker-compose 生成 + .env)。**

### Added
- Console: **`new` 雛形の充実(M80)** — 生成物に `README.md`(クイックスタート + Soyokaze の
  `model/crud/api/auth` 実行例。`--out`/`--namespace` は生成時の値で展開)・`.gitignore`
  (vendor/node_modules/runtime/.env + OS・主要 IDE の設定ファイル/フォルダ除外)・
  `docker-compose.yml`(開発環境サンプル: `php:8.4-cli` で `php -S` + Mailpit。MariaDB は
  コメント欄で差し替え案内)を追加。`.env` も `OIKAZE_MAIL_FROM`・`OIKAZE_COOKIE_SECRET`
  のコメント例と MySQL DSN の明示例で充実。テスト拡充(NewCommandTest)

## [v1.2.0] - 2026-12-24

**M71 ドットパス属性(リレーション列表示)と MySQL FK イントロスペクション修正。**

### Added
- Db/View: **ドットパス属性(M71)** — ActiveRecord `getAttributeValue('category.name')` が
  Yii2 流のリレーション連鎖解決に対応(`category.parent.name` 等の 2 段以上も可。
  中間が hasMany の場合は最初の 1 件、リレーション不存在時は例外でなく null)。
  GridView は `['attribute' => 'category.name']` / `'value' => 'category.name'`
  (文字列パス)をサポートし、列見出しは連鎖先モデルの `attributeLabels()` から解決
  (`getAttributePathLabel()`)。ドットパス列は検索モデル属性ではないためフィルタと
  セル編集(editOnGrid)の対象外。Soyokaze 生成 CRUD の FK 列は
  `['attribute' => 'category_id', 'value' => 'category.name', ...]` 形式に変更
  (旧 `'relation'`/`'relationLabel'` 構文も引き続き利用可)。テスト 12 件追加

### Fixed
- Db: `MySqlSchema::loadTableSchema()` が列ループでテーブル名 `$name` を上書きし、後段の FK・索引読み込みに最後の列名が渡っていた問題を修正。MySQL/MariaDB で `TableSchema::foreignKeys`・`indexes` が常に空になり、Soyokaze の relation 生成(FK → belongsTo/hasMany・relation カラム)が効いていなかった。列ループは `$colName` を使い、`OIKAZE_MYSQL_DSN` 付きで実行できる実 DB 回帰テスト(`SchemaOpsTest::testMySqlForeignKeyIndexIntrospection`)を追加(CI はスキップ)

## [v1.1.0] - 2026-12-23

ヘルパー群 M64〜M70。主要な追加/修正の全文は本セクションに記載します。

### Added
- Helpers/生成物: Soyokaze 生成コードの URL 構築を `Helpers\Url` ベースに移行(M70 拡張)。生成ビュー(create/edit の送信先・一覧遷移リンク・basic index の view/delete リンク、auth の各フォーム action・login リンク)と `example/` のビューが `Url::to()` 経由になる。ルート接頭辞等は UrlResolver 設定に寄せられる
- Helpers: `Oikaze\Helpers\Url` を追加(M70)。M21 の `Web\Url`(`to`/`toRoute`)を委譲し、Yii2 相当の `current()`(現在 URL へのクエリマージ・`null` でパラメータ削除・`absolute` で scheme://host から生成)、`base()`、`home()`、`isRelative()` を追加。クエリは `Request::current()` の queryParams(正本)を優先し URI クエリにフォールバック
- Helpers/生成物: Soyokaze が生成する CRUD 一式(index/create/edit/view・search-model・auth login 一式・form view・spa shell)と `example/` アプリのビューを `Oikaze\Helpers\Html` ベースに移行(M66 拡張)。`Html::csrfField()` を追加(`Web\Html::csrfField()` と同一契約)。`Html::button()` は `type` を強制しない仕様(M66 本体の修正。HTML 既定=submit のため、生成フォームの保存ボタンは `Html::submitButton()` を使用)。生成ビューのラベル置換で `Html::a()` 等の引数には `labelExpr`(PHP 式)版プレースホルダを使用するよう修正 — `labelHtml`(HTML 本文用)だと式内に生テキストが入り parse error/未定義定数になった
- Helpers: Yii2 相当のヘルパー群 `Oikaze\Helpers\` を追加(M64〜M69)。`ArrayHelper`(ドット記法 getValue/setValue/remove/exists、index/map/getColumn/merge/multisort(複数キー・安定・キー保持)/group/filter(ワイルドカード)、`Json`(HTML セーフ encode/decode + `JsonExpression`)、`StringHelper`(truncate/truncateWords/basename マルチバイト・startsWith/endsWith/contains・ordinalize/uuid/split)、`VarDumper`(dump/export)、`Html`(タグ/フォーム要素 + モデル連動 active* 系 + Tailwind クラスプリセット `Html::setTagClasses`)、`FileHelper`(normalizePath/findFiles/copyDirectory/MIME/localize)、`Ip`(CIDR・ワイルドカード・IPv6)、`Markdown`(cebe/markdown の gfm/extra/markdown)・`HtmlPurifier`(ezyang/htmlpurifier、既定は安全要素のみ許可)・`Console`(ANSI 色 + 対話プロンプト、ストリーム差し替え可)・`FormatConverter`(ICU ↔ PHP 日付フォーマット)。`composer.json` に `cebe/markdown ^1.2` と `ezyang/htmlpurifier ^4.18` を同梱(M64〜M69)
- View: GridView の列見出しとセル編集モーダルのタイトルをモデルの `attributeLabels()` から解決(Yii2 `getAttributeLabel` 相当)。ラベル源は FilterModel(SearchModel はモデルのラベルを継承)または先頭 item、`'label'` 指定は最優先。生成モデルの attributeLabels は DB コメント由来なので、一覧の見出しにも DB のラベルが使われる(M63 拡張)
- CLI: `doc/class-list` が trait の protected メソッドも API として掲載するよう修正(組み込み先から呼ぶ protected メソッド = trait の使用面。`GridEditTrait` などが「public メンバーなし」になっていた)(M63 拡張)
- View: GridView カラムに `'content' => fn($model) => HTML` を追加(Yii2 DataColumn `content` 相当)。セル HTML 全体を callable で raw 上書きし、`value`/`attribute`/`format` より優先。エスケープは開発者責任(M63 拡張)
- View: GridView セル編集モーダル(`editOnGrid`)を追加(M62〜M63)。`columns()` の列に `'editOnGrid' => true` を付けると、一覧のセルクリックで列に準じた入力部品(checkbox / radio / text / number / date 等、`editInput` で上書可)のモーダルが開き、保存/キャンセルができる。保存は `POST {route}/update`(生成 CRUD コントローラに同梱の `actionUpdate`・`Oikaze\Web\GridEditTrait`)が処理し、許可属性は `columns()` の editOnGrid から導出されるホワイトリストで絞る(マスアサインメント対策)。バリデーションエラーはモーダル内 422 表示、保存成功で現在 URL のまま再読込(ソート/絞込/ページ位置維持)。モーダルは依存・eval 無しの CSP 安全 JS(`assets/grid/grid-edit.js`・`GridEditAsset`)。手書きコントローラも trait を use すれば同一契約で使用可
- Mail: Symfony Mailer をコア依存に含め、`Oikaze\Mail\SymfonyMailer`(M54)を追加。config の `components['mailer']` に `class` + `dsn`(例: `smtp://localhost:1025`、`sendmail://default`、`failover(smtp://mx1 smtp://mx2)`) を書けば既定の LogMailer から差し替わる。`MailerInterface`/`Message` 契約は不変(Auth/Notification は無変更)。Transport は lazy 構築、配信失敗(不正 DSN・到達不能等)は例外でなく `false` + error ログ、From 空は `false`。SMTP/Sendmail/null は同梱のみで動作(SES/Postmark 等は symfony/http-client が別途必要)
- View: Blade テンプレートエンジンをオプションとして選択可能(illuminate/view を `composer require` した場合のみ)。選択の単位は メソッド(`render($view, $params, 'blade')` / `renderBlade()`) > コントローラー(`Controller::$viewEngine`) > アプリ(`viewEngine` 設定) > 既定(php)。blade エンジン時は `.blade.php` をビュー/レイアウト共に先に探索(無ければ従来の `.php`)。生 PHP テンプレートとの混在を許容し、Soyokaze 生成ビューは常に PHP のまま。コンパイル済みテンプレートは `runtime/cache/blade/` に 0755 で配置

### Security
- Session/DB session: 同一セッション ID の並行リクエストをロックで直列化(FileSession は read→write/close の排他ロック、DbSession は MySQL GET_LOCK)。セッション Cookie と identity Cookie は HTTPS リクエストで secure を自動付与(`cookieSecure` / `cookieParams` で明示上書き可)
- Captcha: 回答を SVG `<text>` に平文埋め込みしない(ベクターグリフパス描画。DOM パースで解けない)
- Log: 機密値の redaction 機能(password/token/secret/authorization 等、ネスト・プレースホルダ込み、`Logger::$redactKeys` で調整)
- Queue: ペイロードの HMAC 署名(`PayloadSigner`、`signingKey` 設定時は fail-closed。鍵未設定は従来挙動)
- Soyokaze: 生成 REST API に fail-closed 認証ガードを既定で出力(未認証は 401)。`--no-auth` で解除
- CsrfMiddleware: `/api/`・`/ai/` 免除の前提と緩和策をドキュメント化
- Serializer: `?extra-fields=` がモデルの任意メソッド(削除/保存)を GET で呼べる問題を修正。extra fields はモデルの `extraFields()` 宣言 + `getXxx()` ゲッターのみ許可
- Serializer: `?expand=` が fields ホワイトリストを迂回し任意属性(password_hash 等)を読める問題を修正。populated relation か宣言済み relation getter のみ許可
- AccessControl: アクション解決を UrlResolver と同一ロジックに統一(REST/モジュール配下の認可迂回を解消)。ルーティング結果を `action` リクエスト属性に明示
- AccessControl: 空ルールで全許可だったのをフェイルクローズ(全拒否)へ。rule の `actions`/`verbs`/`ips` 等が非配列なら起動時例外
- AccessControl: IP ルールを IPv4/IPv6 両対応に(inet_pton 比較)、`/0` マスク拒否
- RBAC: `User::can()/hasRole()` を AuthManager 未設定時にフェイルクローズ(false)へ
- Storage: `LocalFilesystemAdapter` の全メソッドでパストラバーサル/絶対パス/null バイトを拒否
- AI: `DbQueryTool` を fail-closed 化(セミコロン/複数文拒否、`INTO OUTFILE`/`RENAME`/`SET` 等のキーワード拒否、引用符・カンマ結合テーブルもホワイトリスト検査、サブクエリ拒否)。接続側で `MYSQL_ATTR_MULTI_STATEMENTS=false`
- Web: `Html::csrfField()` のトークン二重エスケープ解消。`Html::a()` が `javascript:` 等のスキームを無害化。GridView の CSRF 無し GET 削除リンクを出さない
- Mail/Notification: アドレス/カスタムヘッダに CRLF 検証、From を Host ヘッダ由来にしない(`OIKAZE_MAIL_FROM`)
- Log: メッセージの改行を 1 行化(ログ偽造防止)
- Cache/Queue: `SendNotificationJob` がクラス名をインスタンス化前に検証。FileCache PSR `clear()` は `*.cache` のみ(CLI の全消しは `cache/flush`)
- Storage: `StorageMiddleware` に nosniff + SVG に sandbox CSP、`UploadedFile::store()` の拡張子を英数に限定、ディレクトリ作成を 0755/0700 化
- Soyokaze: GeneratorHub の out/namespace/prefix を検証(生成 PHP へのコード注入・パストラバーサル拒否)、view/controller 生成の id検証、UiAccess のブール判定を厳格化
- Ai: `/ai/chat` 認可なし利用の注意を生成 CLI に警告表示、Soyokaze `--with-two-factor` にミドルウェア配線の注記

### Fixed
- View: GridView の select フィルタで選択肢の value とラベルが入れ替わる問題。`array_merge` が数値キーを再採番するため `['1' => 'はい', '0' => 'いいえ']` が `0=はい/1=いいえ` に化けていた。配列和(`+`)で空選択肢を前置する(M63 拡張)
- Soyokaze: 生成 SearchModel が空文字を数値列に読み込むと `(int)'' = 0` にキャストされ、select の 「--(全件)」 送信で 0 条件(いいえ 等)が掛かってしまう問題。SearchModel は `setAttribute` で空文字を読み飛ばす(ModelSearchFilter は ''/null をスキップ)(M63 拡張)
- Assets: Tailwind ビルドのキャッシュキーが entry ファイルのハッシュのみで、`sourceDirs` を変えても古いコンパイル結果が再利用される問題(AppAsset に `src/View` を足したのに GridView 系クラスが CSS 反映されない例)。bundle ハッシュに sourceDirs を含めて無効化されるように(M63 拡張)
- View: GridView の削除フォームをテーブル内にネストさせない(HTML 不正 — 内側 `<form>` タグはパーサが破棄され、削除ボタンが外側 GET form に属していた)。削除ボタンは `form="grid-delete-{id}"` 属性でテーブル直後の hidden POST フォーム群を参照、"grid-search" 形式の検索フォームに変更
- Db: `Command::bindValues([':名前' => 値])` のコロン付きキーが `rewriteNamedParams` の照会漏れで黙って無視されていた(SQLite では未バインド=NULL → 静かに 0 行マッチ)。裸キー・コロン付きキーの両方を受け付け、重複出現する同名プレースホルダも安全に処理(M62)
- Db: SQLite `Schema` の `isAutoIncrement` 判定が CREATE 文全体の正規表現で全列に真を与える問題(上記 `:t` バインド漏れが createSql を常に空にして隠れていた)。単一列 INTEGER PK の rowid 別名判定に修正 — 全列 autoincrement で ModelGenerator の rules() が空になる副作用も解消(M62)
- Db: 2つ以上の BETWEEN 条件でパラメータ名が衝突し結果が静かに壊れる問題(一意パラメータ名)
- Db: MySQL ネストトランザクション内 DDL で SAVEPOINT エラーが元の例外を置き換える問題+暗黙コミット後のレベル同期
- Db: 自然キー PK モデルの insert で lastInsertId を無条件適用し PK が 0 化する問題(`isAutoIncrement` ガード、SQLite の rowid 別名検知も修正)
- Db: `pk` 列が PostgreSQL で文法エラー(SERIAL/BIGSERIAL 分岐)
- Db: `ActiveQuery::one()/all()` がインスタンスを破壊的に変更する問題(clone)、`exists()` の NULL 先頭行誤判定、クエリキャッシュキーに DSN を含めない混線
- Db: `ModelSearchFilter` の検索値を LIKE エスケープ(`%` で全表スキャンを引き起こせない)
- Validators: `targetAttribute` int キーの複合キー誤判定(unique/exist)。配列値の一律 invalid ガード(`email[0]=x` 等の warning→500 防止)。FileValidator の複数ファイル属性対応。ImageValidator はサイズ検証を先に(メモリ DoS 防止)
- Web: TwoFactorMiddleware が検証ルート自身をリダイレクトし無限ループする問題。ErrorHandler が本番でも 400/422 等で例外メッセージを表示する問題。CORS `['*']`+credentials の組み合わせを例外化。PUT/PATCH/DELETE の urlencoded ボディをパース、不正 JSON は 400。CallbackStream をバイト単位に
- Auth: 自動ログイン Cookie 不在ユーザーでもログイン検証を常時実行(タイミング差列挙防止)、`password_needs_rehash` 適用、ログアウト時に auth_key 再生成、`getId()` を `getIdentity()` 経由に
- Auth: EmailVerificationService が再送時に旧トークンを失効+email 一致を検証
- Soyokaze: `crud --basic` が構文エラーを生成する問題(controller-basic テンプレート使用)、`--with-email-verification` の `\User::class` Fatal、Web UI の actionForm/preview/apply フロー修復+CSRF フィールド付与、生成モデルの列名を var_export 経由に、生成 auth ログインに 2FA リダイレクト+2FA 試行制限
- Queue: DB ドライバに可視性タイムアウト(ワーカークラッシュ後の再取り込み)、Redis ドライバを rPopLPush 化+`recoverReservations()`)、`failed_at` 記録、Worker の alarm を complete 前に解除
- Cache: DbCache の並行 INSERT で例外(PSR-6 違反)→ false 返却
- Console: `db/seed --class` が指定クラスを優先、`.env` 二重引用符エスケープの 1 パス化、Di コンテナの未知クラスに明示例外
- Inflector: 不規則形辞書(status/statuses、address 等)と(ss 終端の誤単数化防止)
- Assets: Tailwind ビルドの `-o`/cd を絶対パス化(相対パスでビルド成功が隠蔽される問題)

## [1.0.0] — 2026-12-20

最初の安定版リリース。

### Added
- MVC アーキテクチャ（URL → コントローラ自動推測、View、Layout、Widget）
- PSR 準拠基盤（PSR-7/11/14/15 等、Nyholm PSR-7）
- Middleware パイプライン（Laravel 風の簡便さを持つ PSR-15）
- Db（Connection / QueryBuilder / ActiveRecord / Migration / Migrator）
- Validators（必須検証群、条件付き rule、SoftDeletes 対応）
- 認証・認可（DB Session、RBAC、メール確認、TOTP 2FA、password reset）
- Mailer（log / php mail）と Notifier（mail / database チャンネル）
- CLI コンソール（PSR 標準流）と Queue + Worker（signal 対応）
- Soyokaze: コードジェネレータ（Gii 相当、CRUD/API/SPA/seed/job/middleware/command ほか）
- AI 連携（NeuronAI 統合 AiComponent、echo driver、DbQueryTool）
- SPA サーバ基盤（manifest resolver、SPA クライアント runtime `assets/spa/oikaze-spa.js`）
- Debug Toolbar（debug 時の SQL / route / メモリ計測）
- Maintenance mode、FileStorage、Swagger UI 標準出荷、route/list、migrate:fresh、db/seed
- i18n（Formatter、複数形、locale 対応生成器出力）
- 開発環境（`Oikaze-docker/`: PHP 8.5 + Apache + MariaDB + Mailpit 一式）
- Composer 開発環境整備（bin proxy、CI: PHP 8.2–8.5 matrix / prefer-lowest /
  archive・fresh install 検証、Dependabot、`composer audit` 常設）

### Fixed
- `Connection::transaction()` が MySQL/MariaDB の DDL 暗黙コミットで
  「There is no active transaction」となる問題（inTransaction ガード追加）
- PHP 8.5 非推奨の `DateTimeInterface::RFC7231` 使用（`HttpCache` をリテラル形式へ置換）
- `oikaze new` 生成ビュー `views/site/index.php` が `?>` 未閉鎖で parse error になる問題
- `oikaze new` 生成 `.env` に PHP タグが混入する問題（dotenv コメント形式へ） —
  alpha.1〜alpha.2 の検証で修正

[Unreleased]: https://github.com/kiyotchi/Oikaze/compare/v1.4.12...HEAD
[Unreleased]: https://github.com/kiyotchi/Oikaze/compare/v1.4.14...HEAD
[v1.4.14]: https://github.com/kiyotchi/Oikaze/compare/v1.4.13...v1.4.14
[v1.4.13]: https://github.com/kiyotchi/Oikaze/compare/v1.4.12...v1.4.13
[v1.4.12]: https://github.com/kiyotchi/Oikaze/compare/v1.4.11...v1.4.12
[v1.4.11]: https://github.com/kiyotchi/Oikaze/compare/v1.4.10...v1.4.11
[v1.4.10]: https://github.com/kiyotchi/Oikaze/compare/v1.4.9...v1.4.10
[v1.4.9]: https://github.com/kiyotchi/Oikaze/compare/v1.4.8...v1.4.9
[v1.4.8]: https://github.com/kiyotchi/Oikaze/compare/v1.4.7...v1.4.8
[v1.4.7]: https://github.com/kiyotchi/Oikaze/compare/v1.4.6...v1.4.7
[v1.4.6]: https://github.com/kiyotchi/Oikaze/compare/v1.4.5...v1.4.6
[v1.4.5]: https://github.com/kiyotchi/Oikaze/compare/v1.4.4...v1.4.5
[v1.4.4]: https://github.com/kiyotchi/Oikaze/compare/v1.4.3...v1.4.4
[v1.4.3]: https://github.com/kiyotchi/Oikaze/compare/v1.4.2...v1.4.3
[v1.4.2]: https://github.com/kiyotchi/Oikaze/compare/v1.4.1...v1.4.2
[v1.4.1]: https://github.com/kiyotchi/Oikaze/compare/v1.4.0...v1.4.1
[v1.4.0]: https://github.com/kiyotchi/Oikaze/compare/v1.3.0...v1.4.0
[v1.3.0]: https://github.com/kiyotchi/Oikaze/compare/v1.2.0...v1.3.0
[v1.2.0]: https://github.com/kiyotchi/Oikaze/compare/v1.1.0...v1.2.0
[v1.1.0]: https://github.com/kiyotchi/Oikaze/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/kiyotchi/Oikaze/releases/tag/v1.0.0

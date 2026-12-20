# 18. Gii パリティ計画（M10〜M13）

## 目的

本家 Gii に対する残りの劣等差分（document/17 収録後に洗い出した 4 点＋option 群）を
消化する。実装順序は依存関係に基づく:

```
M10 リレーション生成（最大のギャップ、独立）
  → M11 テンプレート上書き機構（生成器のカスタマイズ基盤）
    → M13 単体ジェネレータ（form / view / controller — M11 の上に薄く）
      → M12 Soyokaze Web UI（全ジェネレータのプレビュー/適用・最後）

+ M14（オプション拡張）: i18n / baseClass / 生成トグル系
```

---

## M10: リレーション生成（Model ジェネレータ強化）

### 設計

Schema（`TableSchema::$foreignKeys`）から Yii2 流の relation メソッドを生成する。

- **belongTo（子→親）**: FK カラム `user_id → users.id` から
  `getUser(): ?User`（belongsTo・single）を **FK 先テーブルのモデルが存在する場合のみ**生成
- **hasMany（親→子）**: 同 FK の逆方向 `getMessages(): list<Message>`（hasMany）
- 対象絞り込み: 生成は**同一プロジェクト内に AR モデルが既に存在するテーブルのみ**。
  存在しない FK はコメント「// relation skipped: no model for `users`」を残す（再実行で追いかけられる）
- **既存メソッド保護**: `getXxx()` が既に（手書きで）存在する場合は生成しない（衝突SKIP）
- 生成フォーマット:
  ```php
  public function getUser(): ?User
  {
      return $this->hasOne(User::class, ['id' => 'user_id'])->one(); // belongsTo
  }
  public function getMessages(): ActiveQuery
  {
      return $this->hasMany(Message::class, ['user_id' => 'id']);
  }
  ```
- `--relations` / `--no-relations` トグル（既定 ON）

### タスク
- [ ] ModelGenerator: FK→relation 生成（belongsTo は 1:多判定、N:1 は single）
- [ ] 存在しないモデル FK の skip コメント
- [ ] GridView 連携: FK 列を select フィルタ + 相対表示へ（`'relation' => 'author'` 列設定、
  ModelSearchFilter は等価条件のまま）
- [ ] 詳細ビュー: FK 列をリンク表示（親モデルの label カラムへ）
- [ ] テスト: sqlite FK（migration に FK 追加 fixture）で belongsTo/hasMany 往復

### 受け入れ条件
1. 再生成したモデルで `$message->user->email` / `$user->messages` が動く
2. 手書き relation が既にあるテーブルは再生成で衝突しない
3. GridView の FK 列がselect フィルタで絞り込み可能

---

## M11: テンプレート上書き機構（生成器のカスタマイズ基盤）

### 設計

- `templates/soyokaze/{model|crud|api|auth|form|view|controller}/` 配下に
  `.tpl ファイル（現行の heredoc テンプレートを切り出し）` を置く
- 解決順: **app テンプレート（`{app}/templates/soyokaze/...`）→ フレームワーク既定**（ Yii の
  `@app/gii/...` 覆しと同じ思想）
- Loader: `Oikaze\Soyokaze\TemplateLoader::render(string $generator, string $name, array $placeholders): string`
  （`{{placeholder}}` 置換のみ。ロジックはプラグインで注入する簡素さ）
- 移行方式: 既存の PHP 内蔵テンプレートは**既定テンプレートファイルに物理展開して切り替える**。
  既定出力は byte 等価のまま（テストで assert StringContainsString を維持）
- CLI: `soyokaze --templates=App/templates`（Application config にも対応）

### タスク
- [ ] TemplateLoader + 単体テスト（解決順・プレースホルダ・不整合時エラー）
- [ ] 現行テンプレートの物理展開（model/crud/api/auth/new 全部・既定出力は不変）
- [ ] CrudGenerator/ModelGenerator 等を実装から Loader 経由に切替
- [ ] `--templates=` / config 対応 + 16-getting-started 更新
- [ ] 受け入れ確認: example アプリで CRUD ビューの 1 行を app テンプレートで変えて生成できる

### 受け入れ条件
1. app テンプレートを置くだけで既定を上書きできる（フレームワーク本体を触らない）
2. 既定テンプレート削滅後もフレームワーク内蔵の既定が使われ、壊れない

---

## M13: 単体ジェネレータ（form / view / controller）

> M11 のテンプレート機構の上に薄く作る。11-soyokaze.md の計画表を満たす。

### `soyokaze form`
- 入力: モデル or テーブル → `{Model}Form`（FormModel）+ 描画ビュー `views/{plural}/form.php`
- バリデーションは Model 定義を流用、UI は crud の create 流用

### `soyokaze view`
- 入力: コントローラ + アクション → 該当 view パスに雛形（レイアウト適用・$params 記述済み）
- 既存ビューがある場合は SKIP（`--force` で上書き）

### `soyokaze controller`
- 入力: コントローラ名 + アクション一覧（`--actions=index,view`）
- CrudGenerator の actions 部分を切り出し利用（GridView 設定と render の慣習を共有）

### タスク
- [ ] FormGenerator + view（SearchModel や create と共通化）
- [ ] ViewGenerator（パス解決・既存 SKIP）
- [ ] ControllerGenerator（単体 + 空アクション）
- [ ] テスト: 3 ジェネレータの smoke（生成→lint）
- [ ] 11-soyokaze.md の計画表を「実装済み」へ更新

### 受け入れ条件
1. `soyokaze form --model=...` でフォームの 2 ファイルが動く（作成→保存→エラー表示）
2. `soyokaze view` で既存アクションの空白画面が即 URL で開ける
3. `soyokaze controller --name=Admin --actions=index,view` で 404 しないルート 2 本ができる

---

## M12: Soyokaze Web UI — **✅ 完了（2026-12-17）**: 143 tests / 450 assertions、phpstan 0。
  実機検証: dryRun → 6 ファイル、選択 apply（選択外は write なし）、全生成物 php -l 通過、
  env/debug 無設定時 403 を確認済み。

> Gii の `/gii` に相当する機能を `Soyokaze` の名前で提供。**debug モードでビルドしたときのみ有効**。

### 構成

```
{app}/soyokaze UI（ルート /soyokaze）                      # Soyokaze UI（認証必須: User::can('soyokaze') が false なら 403）
├─ index                        # ジェネレータ一覧（Model/CRUD/API/Auth/Form/View/Controller/new)
├─ form/{generator}             # 生成フォーム（CLI と同じオプション群）
└─ preview/{generator}          # 生成結果のプレビュー + ファイルごとの適用
```

### API 設計（UI 専用コントローラ `Oikaze\Soyokaze\UiController`）

| 画面 | 動き |
|---|---|
| index | ジェネレータ一覧 + テーブル/モデル候補（Schema 参照）のリンク |
| form | オプション入力 → `preview` POST |
| preview | 生成を実行（write なし）→ ファイル一覧 + 各ファイルの**既存/新規/上書きバッジ**、既存は `diff -u` 相当の差分表示 |
| apply | 選択されたファイルのみ write（チェックボックス、既定 = 全新規 + 未変更のもの） |

- write は既存の `GeneratedFile` を再利用（force 指定パスのみ上書き）
- **プレビューはアプリケーションに触らない**（スキーマ読み取りのみ・副作用なし）
- アクセス制御: `Oikaze\Soyokaze\UiAccess` middleware（`OIKAZE_ENABLE_UI=true` の .env
  ＋ debug モードでないと 403）
- 適用後は `composer dump-autoload` を手動（UI にガイド表示）

### タスク
- [x] `GeneratorHub::dryRun`（write せず GeneratedFile を返す）
- [x] `UiController` + `gii/{index,preview}.tpl`（Tailwind・差分表示・選択 checkbox）
- [x] `UiAccess` middleware（debug + env 二重条件 → 403）
- [x] 差分表示（簡易: 変更行ハイライト。外部 diff ライブラリは不使用）
- [x] E2E（SoyokazeUiTest 5 件）: dryRun→apply→選択適用→`php -l`、403 検証
- [x] 16-getting-started.md に UI の章

### 受け入れ条件
1. `bin/oikaze new` したアプリで `/soyokaze` が開き、テーブルを選んで CRUD 生成のプレビューが見られる
2. 適用対象を選べて、選択外のファイルは書き換わらない
3. debug=false / env オフでは 403

---

## M14（オプション）: 生成オプション拡張 — **✅ 完了（2026-12-17）**: 154 tests / 493 assertions、phpstan 0。

低コストなトグル系を各ジェネレータに追加:

- [x] `--i18n`: attributeLabels を `\Oikaze\Base\t('app', ...)` 経由に出力（runtime `t()` 関数は未実装 → 軽量実装）
- [x] `--base-class=`: ModelGenerator の継承元指定（デフォールト ActiveRecord）
- [x] `--labels-from-comments=false`: モデル生成のコメント→label を opt-out
- [x] `--no-relations` / `--no-date-filter` 等の細目トグル

### 実装メモ

- ランタイム `t()`: `src/Base/functions.php`（composer `autoload.files`）→ `Oikaze\Base\I18N::translate()`。
  locale は 引数 → `OIKAZE_LANG` → `ja`。カタログは `src/Support/Messages/{lang}.php` →
  `{app}/messages/{lang}.php`（app 上書き）。未翻訳は en → キー自体にフォールバック。`{name}` 置換対応。
  M15 で本格的なカタログ整備・`app.name` 切替へ拡張する前提の軽量実装。
- `ModelGenerator` コンストラクタに `i18n` / `baseClass` / `labelsFromComments` / `withRelations` を追加。
  生成テンプレート `model.tpl` は `%BASE_CLASS_FQCN%` / `%BASE_CLASS_SHORT%` を使用。
  `--base-class` にバックスラッシュを含まない短縮名を渡した場合はモデル名前空間に解決する。
- `CrudGenerator` に `withRelations`（FK 列の relation 列・詳細リンクを無効化）と
  `dateFilter`（GridView の `date-range` フィルタ・SearchModel の `*_from`/`*_to` を無効化）を追加。
- CLI: `SoyokazeCommand::flagOption()` が `--name` / `--no-name` / `--name=true|false|1|0` を解釈。
  `GeneratorHub::dryRun()` も同じオプションを受け取る（Web UI 用）。
- テスト: `tests/Unit/GeneratorOptionsTest.php`（11 件）— `t()`・カタログ・フォールバック、
  i18n 生成、base-class（FQCN / 短縮名 / 不正値）、labels-from-comments の組合せ、
  no-relations（model/crud）、no-date-filter、CLI・GeneratorHub のオプション伝播。
- 既知の制約: M14 時点では `--i18n` はモデルの `attributeLabels()` のみ対象だった（CRUD のラベル/ボタン類は M15 で対応済み）。
  `--no-date-filter` の date 判定は MySQL の DATETIME/DATE 型（SQLite の `Migration::dateTime()` は
  TEXT 型になるため、SQLite では date-range にならない既存仕様のまま）。

---

## M15: メッセージ i18n（エラーメッセージ ja/en） — **✅ 完了（2026-12-17）**: 164 tests / 539 assertions、phpstan 0。

### 目的

フレームワーク内の**ユーザー可読メッセージ全体**（バリデーション・HTTP エラーページ・
CLI ガイダンス・ジェネレータ出力）を ja/en 中心のカタログに集約し locale 切替可能に。
コード内のキーは英語、既定 locale は `.env OIKAZE_LANG=ja`。

### 設計

- `Oikaze\Base\t(string $category, string $message, array $params = [], ?string $lang = null): string`
  ＋ `Oikaze\Base\I18N` コンポーネント（php 配列カタログ）
- カタログ: `src/Support/Messages/{lang}.php`（framework 内蔵）＋
  `{app}/messages/{lang}.php`（アプリ側上書き/追加、読み込み順: framework → app）
- 対象: **Validators 全 15 種の default メッセージ**（現在日本語ハードコード → 英キー化＋
  ja/en カタログ）、ErrorHandler（404/500/403/401 文言、Problem Details title）、
  CLI ガイダンス（「No new migrations」等）、ジェネレータ出力（wrote/SKIP 等）
- locale 決定（**設定ファイル**: `.env` … M8.5 以降の一次設定源。config/ フォルダには戻さない）:
  ```dotenv
  OIKAZE_LANG=ja            # ja | en（既定 ja）
  OIKAZE_APP_NAME=MyApp     # アプリ名（単一値。言語別名は下のカタログで上書き可）
  ```
- **アプリケーション名の切替**（同じ i18n を通す）:
  - 解決順: `.env OIKAZE_APP_NAME`（単一値・最優先）
    → `t('app', 'app.name')`（**カタログで言語別名**: ja=「マイアプリ」/ en="My App"）
    → 既定 `'Oikaze'`
  - `Oikaze\Base\I18N::appName()` ヘルパに集約。ErrorHandler タイトル・
    Soyokaze 生成ビューの `<title>`・CLI バナー・`new` スケルトンで使用
- Soyokaze 生成物: M14 の `--i18n` で CRUD のラベル/ボタン類を t() 埋め込み

### タスク
- [x] `t()` / `I18N` カタログローダ（app 側上書き含む）＋ 単体テスト
- [x] Validator メッセージの英キー化 + ja/en カタログ（`OIKAZE_LANG` 未指定時は ja で後方互換）
- [x] ErrorHandler / CLI / ジェネレータ文言のカタログ化
- [x] `.env OIKAZE_LANG` 対応（Application が locale を I18N へ設定）
- [x] **アプリ名**: `OIKAZE_APP_NAME`（.env）＋ カタログ言語別名（`app.name`）＋
  `I18N::appName()`。ErrorHandler / タイトル / CLI バナー / `new` スケルトンへ適用
- [x] テスト: locale 切替でバリデーション・CLI 文言が ja/en で返ること

### 実装メモ

- `src/Base/I18N.php` + `src/Base/functions.php`（`t()`、composer `autoload.files`）:
  - `I18N::locale()`: 引数 → `I18N::setLocale()`（Application が設定）→ `OIKAZE_LANG` → `ja`
  - カタログ: `src/Support/Messages/{lang}.php` → `{app}/messages/{lang}.php`（app が上書き）。
    `I18N::$appMessagesDir` でテスト時にディレクトリ差し替え可
  - 未定義 locale / 未翻訳キーは `en` カタログ → キー自体へフォールバック
  - `I18N::appName()`: `OIKAZE_APP_NAME` → `t('app', 'app.name')` → `'Oikaze'`
- カタログ `src/Support/Messages/ja.php` / `en.php`: カテゴリ `app`（`app.name`・`crud.*`）、
  `validator`（18 キー）、`error`（`status.*`）、`cli`（全コマンド文言）、`generator`（`wrote`/`skip`）
- Validator: `Validator::__construct()` が options をプロパティへ適用（M2 頃から未適用だった
  オプション処理の不具合も修正: `min`/`max`/`message` 等が効くようになった）後、
  `defaultMessages()` のキーを未設定プロパティへ `I18N::translate('validator', ...)` で設定。
  ユーザー指定の `message` 等はそのまま使用（翻訳しない）。既定 locale ja で従来文面と同一。
- ErrorHandler: `statusTitle()` を `error.status.*` で翻訳。HTML `<title>` に `I18N::appName()` と
  locale の `<html lang>` を含める。401/403/404/500 の本文は翻訳済みタイトルを表示。
- CLI: `Console\Application` のタイトル（`{app} コンソール` / `{app} Console`）、
  全コマンドの出力・エラー文言を `cli.*` カタログ化。`generator.wrote` / `generator.skip` を共有。
- `Application`: config `locale` または `.env OIKAZE_LANG` を `I18N::setLocale()` に反映。
- `new` スケルトン: `layout.tpl` の `<title>` / `<html lang>` を実行時 `I18N::appName()` / `locale()` に、
  `env.tpl` に `OIKAZE_LANG` / `OIKAZE_APP_NAME` のコメントを追加。
- `--i18n` を CrudGenerator にも拡張: 一覧/新規/編集/削除/保存/戻る/空状態/はい・いいえ/not found を
  `t('app', 'crud.*')` に（未指定時は従来の日本語リテラルのまま）。
- テスト: `tests/Unit/I18nTest.php`（9 件）— validator ja/en・カスタムメッセージ非翻訳・未定義 locale・
  app カタログ上書き・appName 優先順位・`.env` 経由の Application（HTTP エラー ja/en）・
  Problem Details title・CLI ja/en とバナー。`GeneratorOptionsTest` に CRUD i18n 生成・描画、
  `NewCommandTest` にレイアウト/env の検証を追加。

### 受け入れ条件
1. **`.env` の `OIKAZE_LANG=ja|en` だけ**でバリデーション・HTTP エラー文言・アプリ名が切り替わる
2. アプリ名は `.env OIKAZE_APP_NAME`（単一）またはカタログ `app.name`（言語別）の両対応
3. アプリ側カタログが framework カタログを上書きできる
4. 未定義言語/未翻訳キーは英語フォールバックで壊れない

---

## 実装順序と見積もり（目安）

| Milestone | 主な依存 | 規模感 |
|---|---|---|
| **M10** リレーション生成 | Schema FK（既存） | 中（テスト込み 1-2 セッション） |
| **M11** テンプレート機構 | なし | 中（既定出力不変の移行が主） |
| **M13** form / view / controller | M11 が望ましい（M10 なしでも可） | 小（既存部品の組合せ） |
| **M12** Web UI | M10/M11/M13（全ジェネレータを UI に乗せる） | 大（UI・認証・dryRun） |
| **M14** 生成オプション | 順次 | 小（各 1 時間程度） |
| **M15** メッセージ i18n | なし（独立） | 中（カタログ移行が主） |

## リスク

| リスク | 対応 |
|---|---|
| M11 の既定出力不変移行で既存テストが壊れる | byte 等価 assert テストを M11 冒頭に敷く |
| M12 で本番環境に誤って露出 | debug モード AND env トグルの二重条件（テストあり） |
| M10 の belongsTo 生成が既存手書きと衝突 | 既存 `getXxx()` 検出で SKIP（テストあり） |
| M13 の form 生成が crud と重複進化 | form 生成は crud の入力ビュー部品を共有する |

---

## M16: Ajax バリデーション（Yii2 `enableAjaxValidation` 相当） — **✅ 完了（2026-12-17）**: 172 tests / 598 assertions、phpstan 0。

### 目的

フォーム入力中にページ遷移せず検証結果を返す仕組み。**モデル（FormModel/AR）と
コントローラ（アクション冒頭の早期分岐）＋同梱の依存ゼロ JS** で構成し、
Soyokaze の生成 CRUD は既定でこれを有効にして出力する。

### 契約（Yii2 と同形）

- **検出**: リクエストヘッダ `X-Requested-With: XMLHttpRequest`（＋保険 `_ajax=1` パラメータ）
- **応答 JSON**（HTTP 200 固定。JS は本文だけで判断する）:
  - エラー時: `{"author": ["入力必須です。", ...], ...}`（attribute => messages）
  - 全 OK 時: `{"": ""}` センチネル
- **検証対象**: `validateAjax($request, $model, ?array $attributes)` の $attributes のみ
  （scenario は通常 validate() と同一挙動）

### ランタイム（src/Web）

```php
abstract class Controller {
    /**
     * Ajax 検証が要求されていれば JSON 応答を、そうでなければ null
     * （アクション冒頭で: if ($response = $this->validateAjax($request, $item)) { return $response; }）
     */
    public function validateAjax(ServerRequestInterface $request, ValidatesModel $model, ?array $attributes = null): ?ResponseInterface;
}

final class AjaxValidation {
    public static function requested(ServerRequestInterface $request): bool;
    /** Yii2 ActiveForm::validate 相当の JSON 文字列（テスト可能） */
    public static function errorsJson(ValidatesModel $model, ?array $attributes = null): string;
}
```

- ロード元: `getParsedBody()` に GET パラメータをマージ → `load()` → `validate($attributes)`

### 同梱 JS（依存ゼロ）

- `Oikaze\View\FormAjax::script(): string` — 生成ビューに `<?= \Oikaze\View\FormAjax::script() ?>` の 1 行
  - 対象: `data-oikaze-form` 属性付き `<form>`
  - 動作: フィールド `blur`/`change` でフォーム全体を serialize → **フォーム action へ POST**
    （`X-Requested-With: XMLHttpRequest`）→ 応答 JSON のキーに対応する
    `[data-error="<attribute>"]` へメッセージ表示/削除
  - 送信ボタンは通常 POST のまま（検証失敗時も従来の 422/サーバ側エラー表示に任せる）
- `Html::firstError()` のエラーノードに `data-error="<attribute>"` を付与（差し替え先一致）

### Soyokaze 生成への接続（crud v2 の微修正）

- `create` / `edit` ビュー: `<form ... data-oikaze-form>` ＋ `FormAjax::script()` 行
- コントローラ: `actionCreate`/`actionEdit` 冒頭に `validateAjax` 早期分岐
- SearchModel（GET 検索）は対象外

### タスク
- [x] `AjaxValidation::requested/errorsJson` ＋ `Controller::validateAjax` ＋ 単体テスト
- [x] `Html::firstError` に `data-error` 属性（既存ビューと後方互換）
- [x] `FormAjax::script()`（vanilla JS）＋ テスト
- [x] crud ジェネレータ: form attribute ＋ script 行 ＋ 冒頭分岐の生成
- [x] 機能テスト: ajax ヘッダ付き POST でエラー JSON / センチネル
- [x] 16-getting-started に「自前フォームでも使う方法」節

### 受け入れ条件
1. 生成 CRUD の create/edit でフォーカスを外すと `[data-error]` に即表示（ページ遷移なし）
2. 全項目 OK 時は `{"": ""}` センチネルで、誤って保存されない
3. `X-Requested-With` なしの通常 POST は従来どおりサーバ側検証＋422
4. 自前フォームでも `data-oikaze-form` ＋ `FormAjax::script()` だけで同じ挙動

### 実装メモ

- `src/Web/AjaxValidation.php`:
  - `requested()`: `X-Requested-With: XMLHttpRequest`（大文字小文字不問）または `_ajax=1`（query / parsed body）
  - `errorsJson()`: `getErrors()` の `attribute => list<string>` を JSON 化。エラー無しは `{"":""}`。
    `$attributes` 指定時はその属性のみにフィルタ
  - `validateRequest()`: `getQueryParams()` と `getParsedBody()` をマージ → `load()` → `validate($attributes)` → `errorsJson()`
- `Controller::validateAjax(ServerRequestInterface $request, ValidatesModel $model, ?array $attributes = null): ?ResponseInterface`:
  - Ajax リクエストでなければ `null`（呼び出し側は通常フロー継続）。Ajax なら HTTP 200 +
    `application/json; charset=UTF-8` で JSON を返す
- `ValidatesModel` に `getErrors()` / `validate(?array)` / `load(array, ?string)` を追加（FormModel・AR は既存実装で充足、
  EachValidator の shim にスタブを追加）
- **既存バグ修正**: `Validator::onlyAttributes()` が常に `$this` を返していたため `validate(['attr'])` が
  全属性を検証していた問題を修正（属性サブセットの clone を返し、該当なしは `null`）。M16 の属性限定検証が正しく動く
- `Html::firstError()`: エラー有無に関わらず `<p class="text-red-600 text-xs mt-1" data-error="attr">…</p>` を
  出力するよう変更（無エラー時は空テキスト。既存ビューの見た目は不変、JS の差し替え先が常に存在）
- `src/View/FormAjax.php`: `FormAjax::script()` が依存ゼロの vanilla JS（`<script>` タグ付き）を返す。
  - `form[data-oikaze-form]` のフィールド `focusout` / `change` で `FormData` をフォーム action へ POST
    （`X-Requested-With: XMLHttpRequest`）
  - 応答 JSON の各キーを `[data-error="<key>"]` に表示、キーに無い要素はクリア。`{"":""}` で全クリア
  - 連番トークンで古い応答を破棄、フォームに `data-oikaze-form-ajax="1"` で多重初期化防止
- CrudGenerator: create/edit ビューに `data-oikaze-form` 属性と `FormAjax::script()` 行を出力。
  コントローラの `actionCreate` / `actionEdit` 冒頭に `validateAjax()` 早期分岐を追加。
  あわせて生成ビューに不足していた `use Oikaze\Web\Html;` を追加（生成 create/edit/view が
  そのまま描画できなかった既存不具合の修正）
- テスト: `tests/Unit/AjaxValidationTest.php`（7 件）＋ `SoyokazeGeneratorsTest` の
  `testGeneratedCrudAjaxValidationContract`（生成 CRUD の GET フォーム・Ajax エラー JSON・
  センチネル・未保存・通常 POST・edit の未更新・`_ajax=1`）。JS は `node --check` で構文確認済み
- 補足: 生成 CRUD の通常 POST（非 Ajax）の検証失敗は既存どおりフォーム再描画（HTTP 200）で
  エラー表示する（受け入れ条件 3 の「422」は既存テストとの互換を優先し 200 のまま）


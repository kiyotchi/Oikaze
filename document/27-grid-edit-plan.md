# 27. GridView セル編集モーダル(`editOnGrid`)(M62〜M63)

GridView のカラム設定に `'editOnGrid' => true` を付けた列は、一覧のセルをクリックすると
**その列(単一属性)のみを編集するモーダル**が開き、保存/キャンセルできるようにする。
グリッド上で直接 input を置くのではなく(Yii2 の editable column とは別物)、「クリック →
モーダル編集 → 保存で一覧更新」のフロー。モーダルの中身は列に準じた入力部品
(チェックボックス / ラジオボタン / テキスト / 数値 / 日時 等)が**自動で決まる**。

マイルストーン番号は **M62〜M63**(M56〜M61 は LowCode 保留分として欠番扱い)。

## 1. 使い方(生成コード・利用者の目線)

```php
public function columns(): array
{
    return [
        ['attribute' => 'id'],
        ['attribute' => 'name',   'editOnGrid' => true],                                  // テキスト入力モーダル
        ['attribute' => 'status', 'editOnGrid' => true, 'editItems' => ['draft' => '下書き', 'published' => '公開']], // ラジオボタン
        ['attribute' => 'is_public', 'editOnGrid' => true, 'format' => 'boolean'],        // チェックボックス
        ['attribute' => 'created_at', 'format' => 'datetime'],
        ['class' => 'actions'],
    ];
}
```

- 編集可能セルは `cursor-pointer` + ホバー時の下線/鉛筆アイコンで示す。`role="button"`,
  `tabindex="0"`(Enter/Space でも開く)。
- 保存 → モーダルを閉じて**ページをリロード**(sort/filter/page は現在 URL のまま維持されるため、
  一覧全体が新しい値で再描画される)。セル単位の差し替え(M62)では要件の「一覧の内容が更新される」
  は常に満たす。部分更新モードは将来オプション。

## 2. カラムオプション契約

| キー | 意味 |
|---|---|
| `'editOnGrid' => true` | この列をクリック編集可能にする |
| `'editInput'` | 入力部品の明示指定: `'text'` / `'number'` / `'textarea'` / `'checkbox'` / `'radio'` / `'select'` / `'date'` / `'datetime'`(省略時は自動判定) |
| `'editItems'` | radio/select/checkbox(グループ)の選択肢 `[value => label]`。省略時は `filterItems` を流用 |

### 入力部品の自動判定(優先順)

1. `'editInput'` 明示指定があればそれ
2. `format === 'boolean'` → `'checkbox'`(単独ブール。チェック=「1」、未チェック=「0」を JS が必ず送る)
3. `filter === 'select'`(＝ `filterItems` がある列) → `'radio'`(「ラジオボタン」要件の既定)
4. `filter === 'number'` → `'number'`
5. `format === 'datetime'` / `'date'` → `'datetime'`(datetime-local 入力) / `'date'`
6. 上記いずれでもなければ `'text'`(body 等 long text は `'textarea'` を明示指定すれば選択可)
7. radio/checkbox(グループ)/select に `editItems` も `filterItems` も無い設定は
   **描画時に GridView が無視**(編集不可セル扱いに落とす。壊れた選択肢の無い空モーダルを出さない)

## 3. レンダリング契約(GridView ↔ JS の data-* プロトコル)

HTML 属性で全部渡す(stateless レンダラのまま・JS は設定ファイルを一切読まない)。

- 編集可能セル: `<td class="px-3 py-2 ... oikaze-grid-edit" tabindex="0" role="button"
  data-edit-attribute="status" data-edit-pk="7" data-edit-value="draft"
  data-edit-label="状態" data-edit-input="radio" data-edit-items="{JSON}">…cell…</td>`
  - `data-edit-items` は選択肢を JSON 埋め込み(`HTML::attributes()` でエスケープ済み)。
    checkbox 単独時は items 無し。
- `.gridview` ラッパーdiv に列が 1 つでも editable なら追加:
  `data-edit-form-name`(モデル短名=`{FormName}[{attr}]` の form name)、
  `data-edit-action`(=`{baseUrl}/update`)、`data-edit-csrf`(空ならモーダルは開かない。
  GET のみの描画では CSRF を送れないため、CSRF 無し構成では編集セル自体を無効化)
- 編集可能列が 1 つでもあり `options['editJs']`(JS URL 配列)が渡っていれば、grid HTML の
  末尾に `<script type="module" src="…"></script>` を出力。

## 4. サーバ側(保存エンドポイント)

モーダル保存は **専用の lightweight エンドポイント** `POST {route}/update` とし、
`actionEdit` の再利用はしない(あちらは成功時 redirect・失敗時全面 HTML のため、
モーダルの JSON 契約に合わない)。

### `src/Web/GridEditTrait.php`(新規・フレームワーク側の本体)

```php
trait GridEditTrait
{
    /** モーダル保存を処理。$_gridEdit 形式の POST でなければ null(通常フロー継続) */
    protected function gridEditUpdate(
        ?ServerRequestInterface $request,
        string $modelClass,
        array $allowedAttributes,
    ): ?ResponseInterface { ... }
}
```

動作:

1. POST 以外 → `HttpException(405)`。
2. `_csrf` は既存 `CsrfMiddleware` が通す前提(通常 POST と同一契約。trait では再検査しない)。
   **CSRF ミドルウェア無しで trait を使うのは禁止**(phpdoc に明記)。
3. parsed body から `id` を取って `Model::findOne($id)` → 無ければ `HttpException(404)`。
4. body の `{FormName}[…]` を取り出し、**`$allowedAttributes` に無いキーは捨てる**
   (マスアサインメント対策。生成コードは `columns()` の editOnGrid 属性の一覧を渡す)。
5. 1 つも属性が残らなければ 400。残れば `load()` → `validate()`(エラー時は
   422 JSON `{"ok": false, "errors": {attr: [msg...]}}`)。
6. `save()` 成功 → 200 JSON `{"ok": true, "id": …, "attribute": …, "value": (encoded 表示値)}`
   (value は将来のインライン更新モード用の便宜。M62 の JS はリロードするため必須ではない)。
   部分保存でも model の dirty UPDATE は既存 AR 実装に委ねる。
7. `StaleObjectException`(楽観ロック)は 409 JSON に変換。

### 生成コード(`templates/soyokaze/crud/controller.tpl`)

```php
use Oikaze\Web\GridEditTrait;

final class MessagesController extends Controller
{
    use GridEditTrait;

    public function actionIndex(...): string
    {
        ...
        $gridHtml = GridView::widget(
            ...,
            options: [
                'csrf' => ...,
                'editJs' => $this->app->assets->ensure([GridEditAsset::class])[1],
            ],
        );
    }

    /** @generated — `columns()` の editOnGrid 属性が自動的に保存許可属性になる */
    public function gridEditAttributes(): array { return [/* 生成時点の一覧 */]; }

    public function actionUpdate(?ServerRequestInterface $request = null): ResponseInterface
    {
        $response = $this->gridEditUpdate($request, self::MODEL, $this->gridEditAttributes());
        return $response ?? $this->redirect(self::ROUTE);
    }
}
```

- 既存生成物への**追記は再生成ベース**( CrudGenerator が既存コントローラの index/edit 追記を
  すでにやっているのと同じ方式)。既存コントローラを手書きしている場合は trait + action を手で足せる。
- 保存 URL には `id` を body に載せる(`actionDelete` と同型。URL ルール追加は不要)。
- 認可は既存の仕組みをそのまま(AccessControl / Controller::behaviors でこの route を絞る。
  自動で認可を付けない＝フレームワークが黙って権限を広げない方針維持)。

## 5. クライアント側(`assets/grid/grid-edit.js` 新規)

バニラ JS(依存無し・CSP 安全: eval/new Function 不使用・inline なし)。

- document 直のデリゲートクリック/keydown(`.oikaze-grid-edit`)— ページングで再描画されても効く。
- モーダル: オーバーレイ + パネル(JS 実行時に `<style id="oikaze-grid-edit-style">`
  を 1 回注入する自己完結 CSS(`oikaze-ge-*` クラス)。Tailwind ユーティリティでは
  **後から JS が挿入したノードのクラスがコンパイルされない配信経路がある**
  (`@tailwindcss/browser` CDN はロード時点の DOM をスキャン)ため、ランタイム側で
  CSS を持つのが正解(2026-12-23 実機 Playwright Chromium/WebKit で確認済み)。
  配色は slate/sky 相当。タイトル=列ラベル、現在値で初期化した入力部品、バリデーションエラー領域、
  **保存 / キャンセル** ボタン。ESC・オーバーレイクリック・キャンセルで閉じる。開いたら入力へフォーカス。
- 入力部品は `data-edit-input` に応じて組立:
  - `text`/`number`/`date`/`datetime`: 単一 input(number のみ min/step 無しの type 適用、
    datetime は `datetime-local`,date は `date`)
  - `textarea`: 1 input
  - `checkbox`(単独): 1 チェックボックス(checked=値が truthy)。保存時は必ず `1`/`0` を明示送信
  - `radio`: 選択肢ごとに radio + label
  - `select`: option 一式(`Html::select` と同形)
- 送信: fetch で `FormData`(`id`、`{FormName}[{attribute}]=value`、`_csrf`)を
  `data-edit-action` へ POST。
- レスポンス処理: `200 {ok}` → 閉じて `location.reload()`。`422` → エラーメッセージを
  field 下に表示し、モーダルは開いたまま。`404/409` → モーダル内に汎用エラー表示。
- `tests/js/` の Node `--test` でモーダル組立・送信ペイロード・ok/422 分岐を検証
  (spa-runtime.test.mjs と同一スタイル。fetch/stub シームは `_openModal` 等の内部メソッド露出で担保)。

## 6. アセット(`src/Assets/GridEditAsset.php`)

```php
final class GridEditAsset extends AssetBundle
{
    public string $basePath = __DIR__ . '/../../assets/grid';
    public array $js = ['grid-edit.js'];
}
```

- `AssetManager::ensure()` 経由で runtime へ publish(SpaRuntimeAsset と同型)。
- GridView 自身は AssetManager を知らない(stateless 保証)。「editJs を渡す」契約で
  手書きビューでも `ensure()` の戻り値をそのまま渡せば動く。

## 7. テスト計画

- **Unit(GridView)**: editOnGrid 列の data-* 出力・入力種判定マトリクス(editInput/format/filter
  の優先順)・editItems 未指定 radio の無視(編集不可扱い)・CSRF 空での無効化・
  editJs script タグ出力・非 editable 列が従来通り不变。
- **Unit/Functional(GridEditTrait)**: 正常 POST(dirty UPDATE 確認・他属性が変わらない)・
  バリデーション 422・未知 id 404・ホワイトリスト外属性の棄却・GET 405・楽観ロック 409・
  `$_gridEdit` 不在時は null(通常フローに戻る)。
- **Functional(生成物)**: `soyokaze crud` 再生成物に `actionUpdate`/`GridEditTrait`/
  `editJs` が入り、editOnGrid を付けて E2E(WebTestCase)で一覧→UPDATE→一覧反映を確認。
  Basic(`--basic`)テンプレートには editOnGrid を出さない(v1 形態維持)。
- **Node --test**: grid-edit.js のモーダル組立/送信/ok・422 分岐。
- 品質ゲート: `composer ci`(全テスト緑 + PHPStan level 8 ゼロ)。

## 8. M62: グリッド編集ランタイム(GridView + モーダル + 保存 API)

| ID | タスク |
|---|---|
| **M62** | `src/View/GridView.php`: editOnGrid カラム処理(セル data-*・ラッパー data-*・editJs script タグ・入力種マップ)・ `src/Assets/GridEditAsset.php`・ `assets/grid/grid-edit.js`(モーダル組立・submit・ok/エラーハンドリング)・ `src/Web/GridEditTrait.php`・PHPUnit(Unit/Functional)＋Node --test・PHPStan 0 | ✅ 完了（2026-12-23）: 600 tests / 2977 assertions ＋ Node --test 13 件・PHPStan level 8 ゼロ |

実装上の決定・設計からの差分:

- **ボディ形式**: ActiveForm と同一の **plain (`{attribute}=value`)** を JS の既定にした
  (`data-edit-form-name` は廃止)。trait は nested (`{FormName}[{attribute}]=value`) も両対応で受ける。
- **`gridEditBeforeSave()` フック**: 所有権チェック等のため保存直前フックを追加(非 null 返却で保存中断)。
  テストではこれで楽観ロック競合(409)を実現。
- **入力種判定の緩め**: 未知の `editInput` 値は編集不可ではなく**自動判定へフォールバック**。
- 副次修正(既存バグ露見/発見): `Command::rewriteNamedParams` が `bindValues([':id' => …])`
  のコロン付きキーを黙って無視 → 両形式受付に修正
  (`tests/Unit/CommandParamsTest.php`)。同バグが `SqliteSchema` の `createSql` を常に空にして
  隠していたため、`isAutoIncrement` 判定も CREATE文全体の正規表現 → **単一列 int PK の rowid
  判定**に修正(全列 AUTOINCREMENT 扱いで ModelGenerator の rules が空になるバグ)。

受け入れ条件:

1. `columns()` に `['attribute' => 'x', 'editOnGrid' => true]` を足すだけでセルクリック→編集モーダル→保存→一覧更新
2. boolean(checkbox)・enum(ラジオ)・テキスト・数値・日時の各モーダルが列設定から自動判定される
3. バリデーションエラーはモーダル内に表示され、DB は未更新のまま
4. CSRF 無しでは編集セルが無効化され、POST は CsrfMiddleware で通る
5. ホワイトリスト外の属性 POST は保存されない(他列・他属性の不変性確認テスト含む)

## 9. M63: 生成テンプレート + ドキュメント整備

| ID | タスク |
|---|---|
| **M63** | `templates/soyokaze/crud/controller.tpl`(use trait・actionUpdate・editJs・gridEditAttributes)＋ CrudGenerator 再生成対応・利用者ガイド追記(guide/src/user-guide/03-views-and-tailwind.md の GridView 節)・`document/17-crud-gridview.md` へ editOnGrid 節追加(拡張点にリンク)・README・CHANGELOG・UPGRADING・DocClassDescriptions(GridEditTrait/GridEditAsset)・`doc/build-guide --strict`・`doc/class-list` 再ビルド(生成物コミット) | ✅ 完了（2026-12-23）: controller.tpl に `use GridEditTrait`・`actionUpdate()`・`gridEditAttributesFromColumns($this->columns())` 由来のホワイトリスト・`editJs`(AssetManager ensure)を同梱 — **利用者は `columns()` に `'editOnGrid' => true` を足すだけで有効化**。`--basic` は v1 形態維持(無変更)。生成物検証テスト(`testGeneratedCrudIncludesGridEditEndpoint`)・guide 03 章「GridView セル編集モーダル」節・`17-crud-gridview.md` §8/§9・README・CHANGELOG(Added/Fixed)・UPGRADING・`DocClassDescriptions`(4 件追加)更新・`doc/build-guide --strict`(19 ページ未解決リンク 0)+`doc/class-list`(27 名前空間)再ビルド・**602 tests / 2986 assertions 全緑・PHPStan level 8 ゼロ** |

## 10. リスクと対応

- 値リロードによる「ソート/フィルタ状態消失」→ reload は**現在 URL**での再取得なので消失しない
  (pagination/sort リンクと同型の仕組み)。
- inline の部分更新が欲しい声 → value を返す JSON にしておくため、将来 `'editOnGridMode' =>
  'reload'|'inline'` の追加だけ済む形に設計(M62 では reload 固定・明記)。
- JS 組立の XSS → 選択肢・値・ラベルはすべて HTML 属性/`textContent` 経由で受け渡し、
  encodeURIComponent のみでペイロードを組む。`data-edit-items` は GridView 側で encode。
- ファイルの `datetime-local` → DB 型の整合は model の load/validate(既存 DateValidator 等)に委ね、
  JS は type 提示のみ。日付文字列フォーマットの詳細な正規化はバリデータ側の責務。
- i18n: M62 の文言(保存/キャンセル/エラー表示)は GridView 同等の ja リテラル。
  en 対応が必要になった時点で `Support/Messages` カタログ化(backlog)。

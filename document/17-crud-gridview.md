# 17. GridView 付き CRUD（Gii 相当の検索・ソート・ページング）

## 目的

Gii の CRUD が既定で出力する「**GridView + SearchModel** による一覧（検索フォーム・
ソート可能ヘッダ・ページャ・更新/削列アクション列）」を `soyokaze crud` の**既定出力**にする。
同時に、検索・ソート・ページングの実体を**ランタイム部品（再利用可能）**として切り出し、
生成コードに頼らず自前ビューでも使える＝拡張しやすい構造にする。

## Gii（Yii2）との対応

| Gii の構成要素 | Oikaze での対応 |
|---|---|
| `SearchModel`（Model を継承、`search()` が DataProvider を返す） | `{Model}Search extends {Model}` ＋ `search(): ActiveQuery`（17.3 参照） |
| `yii\grid\GridView`（widget） | `Oikaze\View\GridView`（render 専用・状態なし） |
| `yii\data\Sort` | `Oikaze\Data\Sort` |
| `yii\data\Pagination` | `Oikaze\Data\Pagination` |
| `ColumnHelper` 由来のフィルタ入力 | スキーマ型 → フィルタ種別の自動マップ（17.4） |

## 1. ランタイム部品（新規・src 配下）

### `Oikaze\Data\Sort`
1 つのソート記述子。**生成コードに閉じない＝どの画面でも再利用できる**。

```php
final class Sort
{
    /** @param list<string> $attributes ソート許可カラム（ホワイトリスト） */
    public function __construct(array $attributes, public string $param = 'sort', public ?string $defaultSort = null) {}

    public static function fromQuery(array $query, ...): self;   // ?sort=-id,name を解釈
    /** @return list<array{0: string, 1: string}> [column, ASC|DESC] （解析済み・許可済み） */
    public function orders(): array;
    public function link(string $attribute, string $baseUrl = ''): string; // ヘッダ用 href（現在状を反転）
    public function directionOf(string $attribute): 'asc'|'desc'|null;
    public function indicator(string $attribute): string; // ↑/↓ 表示（HTML エスケープ済み）
}
```

- 未許可カラムは**黙って無視**（エラーにしない。URL 改変耐性）。
- 出力 SQL へは `Query::orderBy()` に渡す前の `(column, direction) ペア` のみ。列名は
  `QueryBuilder` のクォートを通るため注入は起きないが、**ソート対象はホワイトリストに限る**。

### `Oikaze\Data\Pagination`
```php
final class Pagination
{
    public function __construct(int $page, int $perPage, public int $total) {}
    public static function fromQuery(array $query, int $total, int $defaultPerPage = 20, int $maxPerPage = 100): self;
    public int $page { get; }    // 1 始점・clamp 済み
    public int $offset { get; }
    public int $pageCount { get; }
    /** @return list<array{0: int, 1: string}> page 番号 => URL（page/per-page を維持して再構築） */
    public function links(string $baseUrl = ''): array;
}
```

### `Oikaze\View\GridView`
```php
final class GridView
{
    /**
     * @param list<ActiveRecord> $items
     * @param list<array<string, mixed>> $columns 以下のキーのみ:
     *   attribute      => 連想カラム（ラベル=attributeLabels、値は encode 出力）
     *   'label'        => 見出し上書き。省略時はモデル(FilterModel 或いは先頭 item)
     *                     の getAttributeLabel(attribute) を使用 — 生成モデルの
     *                     attributeLabels は DB コメント由来なので、見出しも
     *                     DB のコメント/モデルラベルが使われる(M63 拡張)
     *   'value'        => callable(ActiveRecord): string（カスタムセル。raw 是非は 'raw' => true）
     *   'content'      => callable(ActiveRecord): string（セル HTML 全体の raw 上書き。
     *                     YII2 DataColumn 'content' 相当(M63+)。value/attribute/format より優先、
     *                     エスケープは開発者責任)
     *   'filter'       => 'text'|'number'|'select'|'date-range'|false
     *   'filterItems'  => select の選択肢 [value => text]
     *   'format'       => 'text'|'boolean'|'datetime'|'date'|'enum'
     */
    public static function widget(
        array $items, array $columns, Sort $sort, Pagination $pagination,
        ?ValidatesModel $filterModel = null, string $baseUrl = '', array $options = [],
    ): string;
}
```
- 出力は Tailwind クラスの `<table>` ＋ **ヘッダ行（a タグでソート切替・▼/▲表示）** ＋
  **フィルタ行（1 行で filter inputs、GET form）** ＋ データ行 ＋ ページャ（« ‹ … › »）。
- `columns` は**プレーン配列設定だけで動き、`value: fn` を入れればどんなセルでも描ける**。
  これが「拡張しやすい」の本体。テンプレート上書きより優先：列の追加/除去・書式変更は
  生成ビューを編集せず **controller 側の `columns()` を編集**すれば済む（17.5）。

## 2. 生成物（`soyokaze crud` v2。既定で ON、`--basic` で旧形）

`soyokaze crud --model=Example\models\Message --out=.` が生成する追加物：

```
{out}/models/{Model}Search.php          # SearchModel
{out}/controllers/{Plural}Controller.php（index/edit 追記・再生成）
{out}/views/{plural}/index.php          # GridView 呼び出しに変更
{out}/views/{plural}/edit.php           # create.php を流用した編集フォーム
```

### SearchModel（Yii2 流に **Model を継承**）
```php
// @generated Oikaze — safe to regenerate
final class MessageSearch extends Message
{
    public function scenarioDefault(): string { return 'search'; } // or scenario = 'search'

    /** 全属性を検索条件として安全扱いにする rules 上書き（バリデーションではなく filter 前処理） */
    public function rules(): array { /* schema 由来 + trim/整数/日付範囲 */ }

    /**
     * @param array<string, mixed> $params GET 配列（`MessageSearch[email]=ai` 形式も可）
     * @return ActiveQuery 条件適用済みクエリ（ソート/ページングは呼び出し側）
     */
    public function search(array $params): ActiveQuery
    {
        $this->load($params, static::class);           // FormModel 形式も両対応
        $query = static::find();
        // 文字列 → like / 数値 → = / boolean → in [0,1] / 日時 → >= from AND <= to
        // 空文字は filterWhere 相当でスキップ
        return $query;
    }
}
```
- **ActiveQuery を返す**のは Gii の DataProvider に相当する最小構成。ソート/ページングは
  `Sort`/`Pagination` が担当し、検索と並び替えが直交する。
- `attributeLabels()`・`rules()` は親モデルを継承しつつ検索に都合の良い上書きのみ生成。

### コントローラ（index/edit）
```php
public function actionIndex(?ServerRequestInterface $request = null): string
{
    $search = new MessageSearch();
    $query  = $search->search((array) ($request?->getQueryParams() ?? []));
    $sort   = Sort::fromQuery($request?->getQueryParams() ?? [], attributes: ['id', 'author', 'email', 'created_at']);
    $total  = (clone $query)->count();
    $pagination = Pagination::fromQuery($request?->getQueryParams() ?? [], $total);

    $items = (clone $query)->orderBy($sort->orders())->offset($pagination->offset)->limit($pagination->perPage)->all();

    return $this->render('index', [
        'route' => self::ROUTE,
        'search' => $search,
        'grid' => GridView::widget(
            $items, $this->columns(),
            $sort, $pagination,
            filterModel: $search,
            baseUrl: self::ROUTE,
        ),
    ]);
}

/** @generated — 列構成はここだけ編集して拡張する */
public function columns(): array
{
    return [
        ['attribute' => 'id'],
        ['attribute' => 'author'],
        ['attribute' => 'body', 'filter' => 'text'],
        ['attribute' => 'created_at', 'format' => 'datetime', 'filter' => 'date-range'],
        ['class' => 'actions'],   // view / edit / delete へのリンク列（GridView 内藤実装）
    ];
}

public function actionEdit(int $id, ?ServerRequestInterface $request = null): string|ResponseInterface { /* create 流用 */ }
```

### ビュー（index は GridView 呼び出しに最小化）
```php
<?= $search->csrfField($csrf) /* GET form は不要なので不要 → GridView が form を出す */ ?>
<?= $grid ?>
```

## 3. フィルタ型マップ（スキーマ駆動）

| カラム（ColumnSchema） | filter | 入力 ↔ 条件 |
|---|---|---|
| 文字列系（phpType=string, text 除く） | text | `LIKE '%x%'`（`like` 自動 wrap は QueryBuilder 実装済み） |
| email カラム | text | 同上 |
| integer / bigInteger / float | number | `=`（完全一致。int cast） |
| boolean | select | `filterItems: ['' => '--', 1 => 'はい', 0 => 'いいえ']`、条件 `in` |
| dateTime / date 系 | date-range | 入力 2 つ：`{attr}_from` / `{attr}_to` → `>=` / `<=` |
| text 系（body 等） | text | 同 text（大規模テーブルは無効化可能：`'filter' => false` に書き換え） |
| **enum カラム（MySQL enumValues 取得済み）** | select | `filterItems = enumValues` |
| 主キー | number | `=` |
| 外部キー（*_id） | number | `=`（v1 は input。プルダウン化は v2：`relationItems()`） |

- フィルタ値は **SearchModel 属性へ `load()` → 各自 `getAttributeValue()` で読む**。
  型キャストは `FormModel::setAttribute`（既存）が担当。
- `sort` / `page` / `per-page` 以外の未知 GET パラメータは無視。

## 4. クエリ文字列の契約（生成画面と API で共通）

```
?MessageSearch[author]=ai        検索条件（モデル名配列形式。プレーンも両対応）
?sort=-created_at,id             ソート（- は DESC、カンマ区で多重）
?page=2&per-page=20              ページング（REST API と同一規約）
```

## 5. 拡張ポイント（意図した拡張軸）

1. **列** — controller の `columns()` だけ編集。`value: fn($item)` で任意セル、
   `'filter' => false` でフィルタ無効化。
2. **検索挙動** — SearchModel の各 `validate{Attr}Search()`（inline validator 相当）を
   手書きで上書き（例: 完全一致→前方一致に変更）。
3. **描画** — `GridView::widget()` を呼ばず自前テーブルを書いても、
   `Sort`/`Pagination`/SearchModel はそのまま再利用可能（部品が独立しているため）。
4. **再生成** — ファイル先頭の `@generated Oikaze` ヘッダ付き。`--force` で上書き時は
   手書き差分が上書きされる点を UI/CLI に明示表示（`soyokaze` は既存 SKIP 方式なので、
   SearchModel 等を改変した場合は `--force` 指定時のみ上書き）。

## 6. 実装タスク

- [ ] `Oikaze\Data\Sort`（解析・ホワイトリスト・link/indicator）＋ 単体テスト
- [ ] `Oikaze\Data\Pagination`（fromQuery・clamp・links）＋ 単体テスト
- [ ] `Oikaze\View\GridView`（Tailwind 表現・5 種 filter 入力・actions 列）＋ 単体テスト
- [ ] `soyokaze crud` v2：SearchModel 生成（型マップ）＋ index ビュー置換＋ edit 生成
- [ ] `--basic` で v1 出力を保持
- [ ] 機能テスト：検索/ソート/ページング/edit の E2E（sqlite 実機）
- [ ] ドキュメント更新：11-soyokaze.md、16-getting-started.md

## 7. 受け入れ条件

1. `soyokaze crud` 直後の一覧が **検索・ソート・ページング・edit リンク付き**で動く
2. 25 件以上投入すると「2/2 ページ」に分割し、`page=2` が正しく機能する
3. `?sort=name` ⇄ `?sort=-name` でヘッダリンクが反転し、未許可カラムは無視される
4. `?MessageSearch[author]=ai` で部分一致に絞り込まれ、空条件は全体と同じ件数
5. `edit` から値変更→保存で dirty UPDATE が走り、一覧に反映される
6. 列追加（例：ユーザー名列 via `value: fn`）が `columns()` の 1 行追加で済む

## 8. セル編集モーダル(editOnGrid・M62〜M63)

`soyokaze crud` 生成コントローラは `use Oikaze\Web\GridEditTrait;` と
`actionUpdate()`(セル編集保存先・`{route}/update`)を同梱する。
`columns()` の任意の列に `'editOnGrid' => true` を足すだけで、そのセルが
クリック編集可能になり、列に準じた入力部品(checkbox / radio / text / number /
date など)のモーダルが開いて単一属性を保存できる。保存許可属性は
`gridEditAttributesFromColumns($this->columns())` が columns() から導出する。

- 詳細設計・data-* 契約・テスト計画: **`27-grid-edit-plan.md`**(M62 完了: 2026-12-23)
- 生成テンプレート: `templates/soyokaze/crud/controller.tpl`(editJs は
  `AssetManager::ensure([GridEditAsset::class])` 経由、編集可能列が無ければ
  script は出ない)
- 利用者ガイド: `guide/src/user-guide/03-views-and-tailwind.md` の
  「GridView セル編集モーダル」節

## 9. 実装タスク(M62〜M63 分)

- [x] `Oikaze\Web\GridEditTrait`(`gridEditUpdate`・`gridEditBeforeSave` フック・
      `gridEditAttributesFromColumns`)＋ 単体テスト(M62)
- [x] `assets/grid/grid-edit.js` + `GridEditAsset`(data-* 契約でモーダル組立・
      POST/422/409/200・CSP 安全)＋ Node --test(M62)
- [x] `GridView` の editOnGrid カラム処理(data-*・wrapper script タグ)＋ 単体テスト(M62)
- [x] `templates/soyokaze/crud/controller.tpl` に trait・actionUpdate・editJs 同梱(M63)
- [x] 機能テスト: HTTP+CSRF 経由の一覧→モーダル保存→一覧反映(M62)

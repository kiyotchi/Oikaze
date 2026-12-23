# ビューと Tailwind

## レンダリング
コントローラから `return $this->render('index', ['name' => $name]);` … `views/site/index.php` を探す。
layout は Application `'layout' => 'main'`(モジュール単位でも上書き可)。

## Tailwind ビルド
`assets/AppAsset.php`(`tailwindEntry = 'css/app.css'`)を宣言し:
```bash
bin/oikaze asset/build --bundle=App\\assets\\AppAsset
```
ビルド済み CSS は `runtime/assets/` にハッシュ付きで配信(`AssetsMiddleware`)。

## Blade テンプレートエンジン(オプション)
`illuminate/view` を入れると Blade 記法(`.blade.php`)を選択できる。既定(未導入)は生 PHP テンプレートで、挙動は一切変わらない。

```bash
composer require illuminate/view
```

**選択の単位と優先順位** — メソッド > コントローラー > アプリ設定 > 既定(php)。手書きビューだけ段階的に Blade 化でき、Soyokaze が生成するビューは常に PHP(`.php` との共存はそのまま)。

```php
// アプリ既定
new Application('app\\controllers', config: ['viewEngine' => 'blade']);

// コントローラー既定
final class BlogController extends Controller
{
    public ?string $viewEngine = 'blade';   // null = アプリに従う
}

// メソッド単位
return $this->render('search', ['q' => $q], 'blade');   // == renderBlade('search', [...])
return $this->render('index', ['n' => $n]);             // 生 PHP のまま(同一コントローラーで混在可)
```

**解決規則** — Blade エンジンの render は `views/{controllerId}/{view}.blade.php` を先に探し、無ければ `.php`。明示拡張子(`render('index.php')`)はそのまま生 PHP として描画。PHP エンジンでは常に `.php` のみ。

**レイアウト** — blade エンジン時は `views/layouts/{name}.blade.php` を先に探す。テンプレートとの値の受け渡しは `@section`/`@yield`・`@push`/`@stack` を使う:

```blade
{{-- views/layouts/main.blade.php --}}
<!doctype html>
<head>{!! $view->head() !!}</head>
<body>
@yield('title')
@stack('scripts')
{!! $content !!}
</body>
```

```blade
{{-- views/blog/index.blade.php --}}
@section('title')
ブログ
@endsection
@push('scripts')
<script src="/x.js"></script>
@endpush
BLOG:{{ $n }}
```

**注意点**

- `{{ $var }}` は自動 `e()` エスケープ(htmlspecialchars ENT_QUOTES)。`{!! !!}` は生出力で開発者責任
- `@endsection` など終端ディレクティブの直前が単語文字だと認識されない — 必ず改行で離す
- コントローラーの render/renderAjax 呼び出しごとに `@section`/`@push` state は初期化される。常駐ワーカーで Blade を描画する場合は描画の合間に `View::flushBladeState()`
- コンパイル済みテンプレートは `runtime/cache/blade/`(非公開・0755)に置かれる
- `illuminate/view` 未導入で Blade を選ぶと、その render で「composer require illuminate/view」を促す例外

## ウィジェット(M24)
```php
<?= \Oikaze\View\ActiveForm::begin('/messages/create', ['csrf' => $csrf]) ?>
<?= $form->field($item, 'title')->textInput() ?>
<?= \Oikaze\View\ActiveForm::end() ?>

\Oikaze\View\GridView / ListView / DetailView / Breadcrumbs / LinkPager / Pjax
```
Widget は(Blade 導入時も)生 PHP テンプレートのまま。

## GridView セル編集モーダル(editOnGrid・M62〜M63)

列見出し(とモーダルのタイトル)は、`'label'` で列に直接指定しない限り
**モデルの `attributeLabels()` から解決**される(生成モデルの attributeLabels は
DB コメント由来なので、見出しにも DB のコメント/モデルラベルが使われる)。
`attributeLabels` に無い属性は従来どおり属性名がそのまま出る。

`columns()` の各列は `'value' => fn($item) => ...`(文字列として `format` 経由・
エスケープ付き)のほか、**`'content' => fn($item) => ...`(セル HTML 全体の raw 上書き・
Yii2 の DataColumn `content` 相当)**が使える。`content` は `value`/`attribute`/
`format` より優先され、エスケープは開発者責任。

```php
['label' => '中身', 'content' => fn ($item) => '<strong>' . Html::encode((string) $item->body) . '</strong>'],
```

`columns()` の指定に `'editOnGrid' => true` を付けると、一覧のその列は「クリック →
列に準じた入力部品のモーダル → 保存/キャンセル → 一覧更新」になる。グリッド上に
input を置く形ではなくYii2 の editable column とは別物で、モーダルはバニラ JS
(`GridEditAsset` が配信する `grid-edit.js`)が data 属性契約だけで組み立てる。

```php
public function columns(): array
{
    return [
        ['attribute' => 'id'],
        ['attribute' => 'name',        'editOnGrid' => true],                    // テキスト
        ['attribute' => 'status',      'editOnGrid' => true,
         'editItems' => ['draft' => '下書き', 'published' => '公開']],          // ラジオ
        ['attribute' => 'body',        'editOnGrid' => true, 'editInput' => 'textarea'],
        ['attribute' => 'is_public',   'editOnGrid' => true, 'format' => 'boolean'], // チェックボックス
        ['attribute' => 'created_at',  'format' => 'datetime'],
        ['class' => 'actions'],
    ];
}
```

- **入力部品の自動判定**(`editInput` で上書可): `format: boolean` → checkbox /
  `format: date|datetime` → 日時 / `filter: select` → ラジオ(選択肢は `editItems`
 優先・次点で `filterItems` を流用) / `filter: number` → 数値 / 既定は text。
 選択肢が必要な部品で選択肢が無い列は編集不可セルとして描画される。
- **保存**: `POST {route}/update`(生成 CRUD テンプレートに同梱の `actionUpdate`)。
 コントローラは `use Oikaze\Web\GridEditTrait;` を入れ、許可属性を
 `gridEditAttributesFromColumns($this->columns())` で導出する — **`columns()` に
 'editOnGrid' => true を足すだけで有効化**され、ホワイトリスト外の属性は保存されない。
- バリデーションエラーはモーダル内に表示(422)、CSRF は既存 middleware 契約。
 保存成功で現在 URL のままページが再読込されるためソート/絞込/ページ位置は維持される。
- **モーダルランタイムの配信**: 生成 CRUD コントローラは
 `$this->app->assets->ensure([\Oikaze\Assets\GridEditAsset::class])[1]` を
 `GridView` の `editJs` オプションに渡す(編集可能列が無いと script は出ない)。
 手書きのビュー/コントローラも同じ行をそのまま使える。
- **保存前フック**: `GridEditTrait::gridEditBeforeSave($item)` をオーバーライドし、
 非 null の Response(例: 403)を返すと保存を中断できる(所有権チェック等に使用)。
- 手書きコントローラでも `GridEditTrait` を use すれば同一の保存 API が使える。
- editOnGrid が無い列・CSRF 無しの描画では script も出ない(従来表示と同一)。

## リレーション列(ドットパス・M71)

Yii2 と同じ**ドットパス記法**でリレーション先の列を一覧に表示できます。
`リレーション名.リレーション名.列名` の連鎖もそのまま書けます。

```php
public function columns(): array
{
    return [
        ['attribute' => 'title'],
        //Yii2 流: 'category.name'/連鎖は 'category.parent.name' でも OK
        ['attribute' => 'category.name'],
        // FK 列のまま検索(セレクト)を付け、表示だけドットパスにする書き方
        // (Soyokaze 生成 CRUD はこの形式で出力する)
        ['attribute' => 'category_id', 'value' => 'category.name',
         'filter' => 'select', 'filterItems' => Category::dropdown()],
    ];
}
```

- 値の解決は `$item->getAttributeValue('category.name')` が担う。リレーション連鎖
  (2 段以上)も可。中間が hasMany の場合は最初の 1 件を採用する。
- `with(['category'])` 等で eager load していれば追加クエリは出ない。無い場合は
  遅延ロード(N+1 になり得る)なので一覧では `with()` を推奨。
- リレーション先が無いセル(FK が NULL 等)は空表示。
- 列見出しは連鎖先モデルの `attributeLabels()` から解決される
  (`'category.name'` → Category の `name` ラベル)。
- ドットパス列(`'attribute' => 'category.name'`)は検索モデルの属性ではないため
  検索・グリッド編集(editOnGrid)の対象にならない。検索は上の例のように FK 列
  (attribute)側に `filter` を付ける。
- 旧構文 `'relation' => 'category', 'relationLabel' => 'name', 'format' => 'relation'`
  も引き続き動作するが、新規はドットパス推奨。

## HTML ヘルパ
`Html::input()/label()/tag()/csrfField()/firstError()` — エスケープは自動、属性は `['required' => true]` 形式。

手書きビューでは Yii2 相当のフルセット `Oikaze\Helpers\Html`(M66)も使えます:
タグ/フォーム要素一式・モデル連動 `active*` 系・Tailwind クラスプリセット(`Html::setTagClasses()`)。
`Web\Html` は内部用のコンパクト版として併存します(一覧は [ヘルパー章](18-helpers.md))。
Soyokaze が生成するビューも `Helpers\Html` と `Helpers\Url` ベースです(M66/M70 拡張)。

## 関連
Bootstrap 相当の部品は持たない(Tailwind プリセットのみ)。

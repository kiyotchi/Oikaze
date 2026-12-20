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

## HTML ヘルパ
`Html::input()/label()/tag()/csrfField()/firstError()` — エスケープは自動、属性は `['required' => true]` 形式。

## 関連
Bootstrap 相当の部品は持たない(Tailwind プリセットのみ)。

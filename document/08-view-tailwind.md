# 08. View と Tailwind 連携

## 目的
- PHP テンプレートエンジン（ Yii2 純正に近い、生PHP + プロパティ注入 ）
- Tailwind CSS を asset パイプラインに統合する

## View
```php
namespace Oikaze\View;

class View extends \Oikaze\Base\Component {
    public array $params = [];       // グローバル変数
    public function renderFile(string $file, array $params): string;
    public function render(string $view, array $params = [], ?object $context = null): string;
    public function beginBlock(string $id, bool $renderInPlace = false): Block;
    public function beginCache(array $properties): FragmentCache;
    public function registerMeta(array $props): void;
    public function registerJs(string $js, int $pos = self::POS_END): void;
    public function registerCss(string $css): void;
}
```
- XSS 対策: `encode()` は `htmlspecialchars`、`Html::encode` との相互運用。
- フラグメントキャッシュ・ブロック・ウィジェットは Yii2 の API 名を踏襲。

## Html ヘルパー
- `Html::a()`, `tag()`, `input()`, `select()`, `checkboxList()`, `errorSummary()` …
- Tailwind 前提の**軽いプリセット**: `Html::button('保存')->class('btn btn-primary')` 風に
  Oikaze 側がクラス名集合（`btn`, `input`, `card`, `alert-success` …）を Tailwind 実体のクラスにマップする
  `Components.php`（Tailwind @apply 相当を PHP 側で保持）を用意する。

## AssetBundle（Tailwind 前提）
```php
abstract class AssetBundle {
    public ?string $sourcePath;
    public array $css = [];      // @relative な scss/css (Tailwindエントリ含む)
    public array $js = [];
    public array $depends = [];
    public array $tailwind = [ 'entry' => 'css/app.css' ]; // @tailwindcss/cli で処理
}
```
- AssetManager:
  - 開発時: `@sourcePath` から `runtime/assets` に公開コピー
  - Tailwind: `vendor/tailwindcss/standalone`（npx `tailwindcss@4` CLI）をビルド時に起動し
    `@source` に `src/controllers/**/*.php`, `views/**/*.php`, `templates/**/*.php` をスキャンさせる
  - 本番時はビルド済み CSS の差分ハッシュでキャッシュ
- `Vite` / `Node` は必須としない（standalone CLI と php 組み込みサーバで動く）。

## レイアウト・命名規約
- `views/layouts/main.php`, `@app/views/...` パスエイリアス（ Yii2 同等の `@app`, `@webroot`, `@runtime`）。
- テンプレート内は生 PHP + `use` でヘルパー。
- テンプレートエンジン: 既定は生 PHP 統一（ Yii2 同様）。**Blade のみオプション**（2026-12-21 更新、`document/25-blade-plan.md` M51〜M53 完了）:
  `illuminate/view` を導入した場合のみ、メソッド/コントローラー/アプリ単位で `.blade.php` を選択できる。
  Soyokaze 生成ビューは常に PHP。

## 実装タスク
- [ ] View（render/blocks/widgets/caching、PSR-7 レスポンス化はアクション側）
- [ ] Html ヘルパー全集 + Components プリセット
- [ ] AssetBundle と AssetManager（css/js 発行、バージョン付き URL）
- [ ] Tailwind CLI 統合（standalone、@source スキャン、キャッシュ）
- [ ] デモ用レイアウトテンプレート（Soyokaze と共有）

## 受け入れ条件
- `/site/index` が Tailwind スタイルのレイアウトで表示される
- AssetBundle 増減で CSS 再ビルドされる

## Widget / View 拡張（M24 実装済み）

### Widget 基底と ActiveForm

```php
use Oikaze\View\ActiveForm;
use Oikaze\Web\Html;

<?php $form = ActiveForm::begin('/messages/create', ['csrf' => $csrf, 'class' => 'space-y-5']); ?>
<?= $form->field($item, 'author')->label('投稿者')->textInput()->hint('120 文字以内') ?>
<?= $form->field($item, 'body')->textarea(['rows' => 6]) ?>
<?= $form->field($item, 'status')->dropDownList(['draft' => 'Draft', 'active' => 'Active'], ['prompt' => '--']) ?>
<?= $form->field($item, 'published')->checkbox() ?>
<?= Html::button('保存') ?>
<?= ActiveForm::end() ?>
```

- `ActiveForm::begin()` は `<form method="post" ... data-oikaze-form>` と hidden `_csrf`（非 GET）を出力。
  `ajax => false` で `data-oikaze-form` と `FormAjax::script()` を省略、`csrf` / `method` / その他は HTML 属性。
- `ActiveForm::end()` は `</form>` と（ajax 時）`FormAjax::script()` を返す。
- `ActiveField`: `label()` / `hint()` / `textInput(['type' => 'email'])` / `passwordInput()` / `textarea()` /
  `dropDownList($items, ['prompt' => ...])` / `checkbox()`（hidden 0 + checkbox 1）/ `error()` をチェーンし、
  echo / `__toString` で `<div>`（label → input → `data-error` ノード → hint）を描画する。
  値は `getAttributeValue()` / プロパティ、ラベルは `getAttributeLabel()` から取得。
- `Oikaze\View\Widget`: `init()` / `run(): string` / `render()`、出力バッファで内容を包む `begin()` / `end()`。

### 表示系 Widget

- `DetailView::widget(['model' => $item, 'attributes' => ['id', 'created_at' => ['format' => 'datetime'],
  ['attribute' => 'status', 'format' => 'boolean'], ['label' => 'Raw', 'value' => fn ($m) => ..., 'format' => 'raw']]])`
- `ListView::widget($items, fn ($item, $key) => '<div>...</div>', $pagination, '/items', ['emptyText' => '...'])`
- `LinkPager::widget($pagination, '/messages', ['prevLabel' => '‹', 'nextLabel' => '›'])`
- `Breadcrumbs::widget(['Home' => '/', 'Posts' => '/posts', 'Detail' => null])`
- `Nav::widget(['Home' => '/', 'Messages' => ['url' => '/messages', 'active' => true]])`
- `Pjax::{isPjax($request), render($id, $content), begin($id), end()}`（`X-PJAX` ヘッダ判定＋`data-pjax` コンテナ）

### View 拡張

- `View::renderAjax($file, $params)`（レイアウトなし描画）と `Controller::renderAjax($view, $params)`
- フラグメントキャッシュ（M19 の `Cache` を Application が `$view->cache` に自動設定）:

```php
<?= $view->cache('sidebar', 60, fn () => renderSidebar()) ?>

<?php if ($view->beginCache('summary', 60)): ?>
    ...高コストな描画...
<?php $view->endCache(); endif; ?>
```

- ビューイベント: `View::$events`（Application が `$app->events` を設定）に `ViewEvent`（`BEFORE` / `AFTER`）を dispatch。
  before で `$event->params`、after で `$event->output` を変更できる。
- テーマ: `$view->theme = ['/app/views' => '/app/themes/dark/views']`（存在するファイルのみ上書き）。
- `Controller::render()` はビュー変数 `$view` を自動注入する。

## Formatter / i18n 高度化（M31 実装済み）

`Oikaze\Base\Formatter` — Yii2 Formatter 相当のロケール別整形：

```php
$f = new \Oikaze\Base\Formatter();          // locale は I18N::locale()（OIKAZE_LANG）
$f->asDate('2026-12-20');   // ja: 2026年12月20日 / en: Dec 20, 2026
$f->asTime($value); $f->asDatetime($value); $f->asTimestamp($value);
$f->asNumber(12345.6);                        // 12,345.6（ICU グルーピング）
$f->asCurrency(1200);                         // ja: ￥/JPY、en: $1,200.00（currencyCode で明示可）
$f->asPercent(0.25);                          // 25%
$f->asBoolean(true);                          // はい / Yes（app カタログ crud.yes/no）
$f->asSize(1536);                             // 1.5 KB（$decimal で 1000 基準）
```

- ext-intl があれば NumberFormatter / IntlDateFormatter を使用、無ければ
  ロケール別の PHP date() 書式と number_format() にフォールバック（テストは `useIntl` トグルで両経路を網羅）。
- `dateFormat` / `timeFormat` / `datetimeFormat`（PHP date() 書式）を明示すると intl をバイパス。
- `parseDateValue()` は DateTime / タイムスタンプ / 'Y-m-d[H:i:s]' 系文字列を受け付ける。

### I18N 拡張（M31）

- 複数形: `I18N::plural($category, singularKey, pluralKey, $count)` — count===1（ja は常に singular）
  でキー選択し、`{n}` をロケール整形（桁区切り）した上で翻訳。カタログ例:
  `en: items.one => 'One item.' / items.many => '{n} items.'`。
- 追加メッセージソース: `I18N::$sources = [dir, ...]` — `dir/{lang}.php` を検索。
  優先順は framework → sources → app `messages/`（app が最後＝最優先）。

## SPA サーバー基盤（M32 実装済み）

`Oikaze\Spa\Spa` — SPA シェル（マウントノード・起動データ・アセットタグ）をレンダリングする:

```php
$spa = new \Oikaze\Spa\Spa(['title' => 'My App', 'manifest' => $manifestPath], $app->assets);
return $spa->render($request, ['item' => $item->toArray()]);   // ページ単位の初期データ付き
```

- **起動データ（boot）**: `<script type="application/json" id="oikaze-boot">` に
  `url / route / locale / csrf（token・param・header）/ user / flash / routes / initialData / config`
  を収める。JSON は `JSON_HEX_TAG|HEX_APOS|HEX_AMP|HEX_QUOT`（`</script>` ブレイクアウト不能）＋
  `application/json` スクリプトは実行されない＝XSS 安全。
- **user**: `Auth\User` の identity から `userAttributes`（既定 `['id', 'name']`）のみ安全出力。
- **アセット解決**: `devServer`（Vite 開発: `@vite/client`＋エントリ）／`manifest`
  （`ManifestResolver`: `oikaze` 形式＝scripts/styles/preload のリスト、`vite` 形式＝
  エントリの `imports` グラフを追跡して CSS/JS を収集・重複除去）。マニフェスト不在は
  警告ログ＋アセットなし（500 にしない）。
- **CSP**: `cspNonce` 指定時、boot script / stylesheet / module script に `nonce="..."` を付与。
  ランタイムは `eval` 不使用・外部 JS のみ。開発時の devServer は別オリジンなので CSP を調整。
- **カスタムシェル**: `shellView` に PHP ファイルを指定可（`$boot` / `$bootJson` / `$mountId` /
  `$styleTags` / `$scriptTags` … を受ける）。`shellView` 省略時は内蔵簡易シェル。
- ランタイム JS は `SpaRuntimeAsset`（`assets/spa/oikaze-spa.js`、ESM＋`window.OikazeSpa`）
  を `AssetManager::ensure()` でハッシュ付き配信（M33 でルータ/API クライアントへ拡張）。

### ランタイム API とフレームワーク共存（M33 実装済み）

`assets/spa/oikaze-spa.js`（ES2020・依存なし・CSP 安全）は ESM と `window.OikazeSpa` の両方で使える:

```js
import { createApp, boot } from '/assets/oikaze-spa-xxxx.js'; // or window.OikazeSpa

const app = createApp({
  mount: '#oikaze-app',
  routes: [
    { path: '/', name: 'home', render: () => '<h1>Home</h1>' },
    { path: '/items/:id', name: 'item.show',
      loader: async (ctx) => app.api.get('/api/items/' + ctx.params.id),   // キャンセル時は ctx.signal
      render: (ctx) => '<h1>' + ctx.data.title + '</h1>' },
    { path: '*', name: '404', render: () => '<h1>Not found</h1>' },
  ],
  beforeEach(to) { /* false=中止 / 文字列=リダイレクト */ },
  afterEach(to, from) {},
});
app.start();
```

- `api`（同梱の `createApiClient()`）は boot の CSRF トークンを `csrf.header` へ自動付与、
  JSON 送受信、非 2xx は `ApiError {status, data, headers}`。
- **React/Vue/Svelte 等との共存**: `render(ctx)` 内で好みのフレームワークを
  `ctx.el` へマウントし、**アンマウント関数を戻り値にする**と遷移時にクリーンアップされる:

```js
{ path: '/vue/:id', name: 'vue.show', render: (ctx) => {
    const container = document.querySelector(ctx.el);
    const vm = createVueApp(ItemView, { propsData: { id: ctx.params.id } });
    vm.mount(container);
    return () => vm.unmount();   // ← 戻り値が cleanup（遷移時に呼ばれる）
  }, loader: (ctx) => app.api.get('/api/items/' + ctx.params.id) }
```

- MVC ページへのリンクは `data-spa-reload`（通常遷移に戻す）とすれば共存できる。


# 02. MVC（Controller / View / Model の役割分担）

## 目的
Yii2 風の MVC を、DIコンテナとPSR-7/15の上に実装する。

## Controller
```php
namespace Oikaze\Web;

abstract class Controller extends \Oikaze\Base\Component {
    // 依存はアクションメソッドやコンストラクタで PSR-11 から解決
    public function render(string $view, array $params = []): ResponseInterface;
    public function asJson(mixed $data, ?callable $formatter = null): ResponseInterface; // API用
    public function redirect(string $url): ResponseInterface;
    public function behaviors(): array;  // ミドルウェア指定にも対応（後述04）
}
```

- アクションはパブリックメソッド `actionXxx()`。
- パラメータバインディング: リフレクションで `$_GET/$_POST/route params` を名前一致でバインド（ Yii2 同等 ）。型チェックは厳密に。
- 独立クラスアクション（ Yii2 の `action()` オーバーライド＋`InlineAction` 相当）もサポート。

## Module（M25 実装済み）
```php
namespace Oikaze\Base;

class Module extends Component
{
    public string $id = '';
    public string $basePath = '';
    public string $controllerNamespace = ''; // 例: App\modules\admin\controllers
    public string $viewPath = '';            // 未設定時は {basePath}/views
    public ?string $layout = null;           // null は親モジュール/アプリの layout を継承
    public string $defaultController = 'default';
    public array $modules = [];              // 子モジュール定義（class|config|Module）
    public ?Module $parent = null;
    public ?Container $container = null;

    public function init(): void {}
    public function getModule(string $id): ?Module;   // "admin/shop" のネスト表記も可
    public function hasModule(string $id): bool;
    /** @return array<string, Module> */
    public function getModules(): array;
    public function addModule(string $id, Module|array|string $definition): Module;
    public function createController(string $id): Controller;
    public function getViewPath(): string;
    public function getLayout(): ?string;             // 自身の layout、なければ親へ遡る
}
```
- 設定例:
  ```php
  new Application('app\\controllers', [
      'modules' => [
          'admin' => [
              'class' => AdminModule::class,
              'viewPath' => __DIR__ . '/modules/admin/views',
              'modules' => [
                  'shop' => ['class' => ShopModule::class, 'layout' => 'shop'],
              ],
          ],
      ],
  ]);
  ```
- `Module::instantiate()` が class 名 / 設定配列 / Module インスタンスから生成し、`init()` を呼んだ後に子モジュールを再帰的に構築する。
- `Application` がモジュールルートとして `getModule()` / `hasModule()` / `getModules()` / `createModuleController()` を提供。
  `modules` 設定は `UrlResolver::$modules` へ渡され、モジュール URL の解決・`parseRequest()` に使われる。
- モジュール経由の `Controller` には `public ?Module $module` が設定される。
  `Controller::render()` / `renderAjax()` はモジュールの `viewPath` をビュー基底に使い、レイアウトは
  `Controller::$layout` → モジュールの `getLayout()` → `Application::$layout` の順で決定。
  レイアウトファイルはモジュール（自身→親）の `viewPath/layouts/{layout}.php` を優先し、無ければアプリの `viewPath/layouts`。
- URL からのモジュール推測・ネスト・REST/classMap 共存・URL 生成は 03-routing.md 参照。

## Model
- **ActiveRecord 系** → 05-database.md
- **Form/DTO 系** → 06-validation.md（`FormModel`：属性＋バリデーション＋シナリオ）
- 属性のラベル付、シナリオ（scenarios）、一括代入（`load()`）は FormModel と ActiveRecord で同じトレイト `HasAttributes` を共有。

## 受け入れ条件
- `SiteController::actionIndex()` が `/` で発火し、View が描画される
- アクション引数への GET/POST 自動バインドが動く

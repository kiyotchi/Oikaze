# class Oikaze\Soyokaze\UiController

Soyokaze Web UI（Gii 相当）。classMap で 'soyokaze' → このコントローラを設定して使用する。

```php
UiController extends Controller
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $id, Oikaze\Web\Application $app)` | — |
| `->actionApply(string $generator, ?Psr\Http\Message\ServerRequestInterface $request = null) : Psr\Http\Message\ResponseInterface` | POST /soyokaze/apply/{generator} — 選択されたファイルのみ書き込み |
| `->actionForm(string $generator, ?Psr\Http\Message\ServerRequestInterface $request = null) : Psr\Http\Message\ResponseInterface` | GET /soyokaze/form/{generator} — オプション入力フォーム(監査修正: 404 になっていた) |
| `->actionIndex() : Psr\Http\Message\ResponseInterface` | — |
| `->actionPreview(string $generator, ?Psr\Http\Message\ServerRequestInterface $request = null) : Psr\Http\Message\ResponseInterface` | dry-run 画像+unified diff を表示する(M47) |
| `UiController::diffSummary(string $existing, string $new) : array` | diff -u 相当の概要（外部ライブラリ不使用）。 |

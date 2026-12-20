# 25. Blade テンプレートエンジン オプション

## 目的

View に **Blade をオプションとして選択できる** ようにする。

- **選択の単位はメソッド → コントローラー → アプリケーションの 3 段階**（優先度順）
- 既定は従来どおり生 PHP テンプレート（既存アプリ・既存挙動は一切変更なし）
- **Soyokaze 生成コードは常に PHP を対象とする**（Blade は手書きビュー用の選択肢）
- テーマ・ビューイベント・フラグメントキャッシュ・レイアウト機構は PHP/Blade 共通で動く

手書きの既存 PHP テンプレートと Blade の **混在** を許容する（同一コントローラーでメソッドごとに PHP/Blade を切替可能。Blade を選んだ render でも `.php` テンプレートを明示すれば生 PHP として動く）。

## 方針・設計

### 1. 依存の入れ方（opt-in の suggest）

`illuminate/view`（Laravel の Blade 実装本体）を **ソフト依存（suggest）** にする。

```jsonc
// composer.json
"suggest": {
    "illuminate/view": "Blade テンプレートエンジン利用時 (composer require illuminate/view)",
    ...
}
```

- コア（`oikaze/oikaze`）は illuminate に依存しない。**コア require には入れない**
- `composer require illuminate/view` した場合のみ Blade が有効化できる
- テスト常時検証のため `require-dev` に追加（CI では常にインストールされ、Blade テストが走る）
- 直接のラッパー（`jenssegers/blade` 等）は使わない。停滞気味の薄いラッパーを経由するより、`illuminate/view` を直接組み立てる方が維持しやすく PHP 8.2+ 対応も明確

**バージョン選定**： `illuminate/view ^12.0`（PHP 8.2+）。検証時点の Laravel 系最新安定帯に合わせて選び直してよい。

### 2. エンジン抽象化（小さく始める）

`src/View/TemplateEngineInterface.php` を新設:

```php
interface TemplateEngineInterface
{
    /** @param array<string, mixed> $params */
    public function render(string $file, array $params): string;
}
```

- `View::renderFile()` が拡張子で振り分け:
  - `.blade.php` → BladeEngine
  - それ以外 → 従来の include 方式（現状コードをそのまま）
- ウィジェット（GridView 等）の内部テンプレート・**Soyokaze 生成ビューは常に PHP**（変更なし）

`ViewEvent`（before/afterRender）とテーマ解決は renderFile 直前後で処理されるため、**エンジン非依存のまま** 動き続ける。

### 3. BladeEngine

`src/View/Blade/BladeEngine.php`（`Oikaze\View\Blade\BladeEngine`）:

- 内部で Illuminate の `Factory` + `FileViewFinder` + `BladeCompiler` + `CompilerEngine` + `Filesystem(illuminate/filesystem)` + `Dispatcher(illuminate/events)` を自前で組み立てる
- レンダ呼び出しは `factory->file($file, $params)->render()`（**完全パス描画**）。`FileViewFinder` は無効化しない — Blade の `@include` 相対解決のために通常どおり機能させる
- コンパイル済みキャッシュ: 既定 `{viewPath}/../runtime/cache/blade/`（設定可能）。ディレクトリは 0755 で作成（監査方針準拠）
- グローバル share: `'view'`（Blade 内で `$view` として Oikaze View にアクセス、`registerJs`/`registerCss`/`head()` 用）
- Blade `{{ }}` は自動 `e()`（htmlspecialchars ENT_QUOTES）エスケープ。`{!! !!}` は生出力で開発者責任（ドキュメントに明記）
- **構築は遅延（lazy）**： `View` が BladeEngine を保持し、最初に blade 描画が要求された時点で組み立てる。illuminate/view 未インストールのときは **その時点で** 「composer require illuminate/view」を促す明確な例外（helpful エラー）

### 4. 選択の単位と優先順位

```
メソッド（render 呼び出しの明示） > コントローラー（$viewEngine プロパティ） > アプリ設定（viewEngine） > 'php'(既定)
```

**① アプリ既定（config）**

```php
$app = new Application([
    'viewEngine' => 'php',                   // 'php'(既定) | 'blade'
    'bladeCachePath' => ...,                 // 省略時 {viewPath}/../runtime/cache/blade
    ...
]);
```

**② コントローラー単位**

```php
final class BlogController extends Controller
{
    public ?string $viewEngine = 'blade';    // 'php' | 'blade' | null(アプリに従う)
}
```

**③ メソッド単位**

```php
// render() の第 3 引数でエンジンを明示（null = コントローラー/アプリに従う）
public function actionSearch(): string
{
    return $this->render('search', ['query' => $q], 'blade');
}

// 糖衣メソッド: render('view', $params, 'blade') と等価
return $this->renderBlade('search', ['query' => $q]);
```

- `render()` / `renderAjax()` に `?string $engine = null` 引数を追加（`renderBlade()` は糖衣）
- 未知のエンジン値は **その render 時に例外**（app 既定の `viewEngine` 未知値は Application 構築時に例外 — fail fast）
- コントローラーの `$viewEngine = 'blade'` 未インストール時: その render 時に上述の helpful 例外（アプリ全体モードでなくとも同じ挙動）

### 5. レイアウト連携

レイアウト解決（controller → module → app の順で探索）を維持し、**その render で使用するエンジン** に応じてファイル探索を切り替える:

- engine = blade のとき: `{layouts}/{name}.blade.php` を先に探し、なければ `.php`
- engine = php のとき: `.php` のみ（既存動作）

- Blade レイアウトは `$content` パラメータを受け、`{{ $content }}` で出力（`<head>` 内で `{!! $view->head() !!}`）
- Blade 独自の `@extends` はトップレベルでは使わず **Oikaze のレイアウト機構に乗る** 方式を推奨:
  - ビュー側: `@section('title') ... @endsection`、`@push('scripts') ... @endpush`
  - レイアウト側: `@yield('title')`、`@stack('scripts')`
  - Oikaze はビュー → レイアウトの順に同一 Factory で描画するため、`@section`/`@push` がレイアウトの `@yield`/`@stack` に渡る
- `@extends` を使う場合は `$this->layout = null` にして自己完結させる（Controller::render 経由だと二重レイアウトになる。ガイドに明記）
- **混在の組み合わせは両方向で動作**： 「PHP ビュー + Blade レイアウト」「Blade ビュー + PHP レイアウト」（いずれも文字列を渡し合うだけ）

**メソッド単位スイッチでのレイアウト**: 同一コントローラー内で `render('search', …, 'blade')` は blade レイアウト（`.blade.php` 優先）を採用し、`render('index', …)` は `.php` レイアウトを採用する。片方だけ blade を使うメソッドがレイアウトを共有したい場合、レイアウト側（blade または php）は受け取る `$content` が文字列であるためどちらのビューからでも機能する。

**factory-global state の注意**： `@section`/`@push` の状態は Factory が保持する。FPM ではリクエストごとに新規 Application/Factory なので問題ない。長時間常駐ワーカーで Blade を使って描画する場合（メールテンプレート等）は、トップレベル描画前に状態が残留しないよう留意（将来 `Factory::flush()` 呼び出しを BladeEngine に追加できる。当面はドキュメント注意）。

### 6. ビュー名の解決規則

**Controller::render / renderAjax**（エンジン = blade のとき）: 拡張子なしのビュー名は `{viewPath}/{controllerId}/{view}` に対して

1. `.blade.php` を先に探す
2. `.php` に fallback

- 拡張子が明示された名前（`render('index.blade.php')` / `render('index.php')`）はそのまま pass-through
- **engine = php（既定）のときは `.php` のみを探す（blade-first 探索なし）→ 既存挙動完全不変**
- engine = blade のときに `.php` を明示すれば生 PHP として描画される（両者が同名で存在する場合は blade が優先 — ガイドに記載）
- blade 無効（engine = php 側からの直接パス）で `.blade.php` が View::renderFile に渡った場合（拡張子明示パス）は「illuminate/view をインストールし blade エンジンを指定」を促す **helpful 例外**

**Soyokaze 生成ビュー**: 常に `.php`（解決規則の変更対象外。blade コントローラーで Soyokaze 生成ビューを描く場合は明示で `.php` が解決されるか、blade-first 探索はビュー名が同一の `index.blade.php` が存在しない限り `.php` に落ちるため実害なし）

### 7. Soyokaze（Gii 相当）

- **生成コードは Blade の対象外。常に PHP を生成する**（今回の前提に基づき `--engine` オプションは設けない）
- Blade は手書きビューで使う選択肢であり、Soyokaze が生成した CRUD ビューは従来どおり PHP（GridView ウィジェット呼び出しを含む）

### 8. モジュール・Pjax/Ajax 対応

- モジュール: 完全パス描画のため自然に対応（モジュール viewPath 内で同じ解決規則、モジュールレイアウト探索もエンジンに応じた blade-first を適用）
- renderAjax / Pjax（GridView の pjax 再描画）: render と同一の解決規則・エンジン引数で対応

### 9. テスト計画

- BladeEngine 単体: コンパイル、`@section`/`@yield`、`@push`/`@stack`、`e()` エスケープ、`$view` share
- `$view->registerCss` + blade レイアウトで `head()` に出ること（registrations はエンジン非依存）
- View::renderFile の拡張子振り分け・blade 無効時の helpful 例外
- **優先順位テスト**: メソッド明示 > コントローラー `$viewEngine` > アプリ `viewEngine` の各段階
- 探索規則: blade エンジン時は blade-first、php エンジン時は `.php` のみ
- **混在レンダリング**（PHP view + blade layout / blade view + PHP layout の両方向、同一コントローラー内 method 単位混在）
- テーマ上書き（.blade.php テーマファイル）、ViewEvent 発火、フラグメントキャッシュが Blade 出力を包めること
- renderAjax（blade）
- PHPStan クリア、既存全テスト無修正で緑（後方互換の証明）

## 実装イメージ

```
composer.json        suggest + require-dev illuminate/view ^12.0
src/View/
  TemplateEngineInterface.php   （新設）
  Blade/BladeEngine.php         （新設: Factory 組立 + 完全パス描画 + share('view')、lazy 構築）
src/Web/
  View.php                      BladeEngine 保持（lazy）+ renderFile の拡張子分岐 + bladeEngine() 取得
  Application.php               viewEngine / bladeCachePath 設定キー（app 既定値）
  Controller.php                $viewEngine プロパティ、render()/renderAjax() へ ?string $engine 引数、
                                renderBlade() 糖衣、layoutFile() へエンジン引数、blade-first 解決
tests/View/BladeEngineTest.php  など
```

## セキュリティ

- Blade `{{ }}` 自動エスケープ（`e()` = htmlspecialchars ENT_QUOTES）— `Html::encode` と同じ挙動
- `{!! !!}` 生出力は開発者責任 — ガイドに明記
- コンパイル済み PHP は `runtime/cache/blade/`（非公開ディレクトリ）に置かれ、非 web 公開
- コンパイルキャッシュディレクトリ・ファイルは 0755
- 完全パス描画（ViewEvent・テーマ解決後のパスをそのまま Blade に渡す）

## マイルストーン

| ID | 内容 | 完了条件 |
|----|------|----------|
| **M51** | エンジン抽象化（TemplateEngineInterface）+ BladeEngine（lazy 構築・helpful 例外）+ app 既定設定 | ✅ 完了（2026-12-21）: `src/View/TemplateEngineInterface.php`・`src/View/Blade/BladeEngine.php`（+`PersistingFactory`）・`View::$bladePaths/$bladeCachePath/bladeEngine()`・`Application` 設定キー `viewEngine/bladePaths/bladeCachePath`（未知値は構築時例外）・illuminate/view v12.77 を suggest + require-dev・11 tests 追加（549 tests / 2840 assertions 全緑・PHPStan 0） |
| **M52** | コントローラー/メソッド単位スイッチ（$viewEngine・render 引数・renderBlade）+ レイアウト・テーマ・イベント統合 | ✅ 完了（2026-12-21）: `Controller::$viewEngine`・`render()/renderAjax()` へ `?string $engine` 引数・`renderBlade()` 糖衣・優先順位「メソッド > コントローラー > アプリ > php」・blade エンジン時のみ blade-first 解決（view/layout）、トップレベル render 前に `View::flushBladeState()`（@section/@push 隔離）・14 tests 追加（563 tests / 2863 assertions 全緑・PHPStan 0） |
| **M53** | ドキュメント整備（guide 追記・UPGRADING 追記・README/08-view 言及更新） | ✅ 完了（2026-12-21）: guide「ビューと Tailwind」章へ Blade セクション追加（選択単位・解決規則・layout の @section/@yield 例・注意点）・Cookbook に「手書きビューだけ Blade 化する」レシピ追加・TOC 更新・`doc/build-guide --strict` 再ビルド（未解決リンク 0）・README(View 行+suggest 行)・CHANGELOG Added・UPGRADING 追記・`document/08-view-tailwind.md` の方針更新・**公式サイト `self-document/index.html` 更新**（View/フォームカード+details・比較カード「テンプレート」・機能一覧・正直な注意点） |

推奨着手順: **M51 → M52 → M53**。

## 互換性

- 既定（何も設定しない）は **挙動完全不変**。既存テストが無修正で通ることを互換性の証明に使う
- blade への切替はビューファイル追加のみでメソッド単位から段階的に可能（`.php` との共存。Soyokaze 生成物にも影響なし）
- 長時間常駐プロセスでの Factory 再利用時は `@section`/`@push` 残留に注意（ドキュメント記載、将来 `Factory::flush()` 対応余地）

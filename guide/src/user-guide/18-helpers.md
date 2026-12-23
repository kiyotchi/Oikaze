# ヘルパー

Yii2 相当のヘルパークラス群(`Oikaze\Helpers\`、M64〜M69)。すべて静的メソッドで、
`BaseXxx` + `Xxx extends BaseXxx` の二層構造のため、`ArrayHelper` などを継承した自前クラスへ差し替えて挙動をカスタマイズできます。

| ヘルパー | 用途 |
|---|---|
| `ArrayHelper` | 配列操作(ドット記法パス・index/map/merge/multisort/filter) |
| `Json` | HTML セーフな JSON encode/decode |
| `StringHelper` | マルチバイト文字列ユーティリティ |
| `VarDumper` | 可読 dump / eval 可能な export |
| `Html` | タグ生成・フォーム要素・モデル連動 active* 系 |
| `FileHelper` | パス正規化・再帰コピー/削除/MIME 判定 |
| `Ip` | IPv4/IPv6 CIDR・ワイルドカードマッチ |
| `Markdown` | Markdown → HTML(cebe/markdown) |
| `HtmlPurifier` | HTML サニタイズ(ezyang/htmlpurifier) |
| `Console` | CLI 向け ANSI 色・対話プロンプト |
| `Url` | URL 生成(`Web\Url` 委譲 + current/base/home/isRelative) |
| `FormatConverter` | ICU ↔ PHP 日付フォーマット変換 |
| `Inflector`(`Oikaze\Base`) | キャメル/スネーク・単数複数・モデルクラス名 |

```php
use Oikaze\Helpers\{ArrayHelper, Json, StringHelper, VarDumper};
use Oikaze\Helpers\{Html, FileHelper, Ip, Markdown, HtmlPurifier};
use Oikaze\Helpers\{Console, FormatConverter};
```

## ArrayHelper

```php
ArrayHelper::getValue($row, 'profile.name', '不明');     // ドット記法の入れ子取得
ArrayHelper::getValue($rows, ['a', 'b.c']);              // 配列パス(ドットを含むキーも安全)
ArrayHelper::setValue($arr, 'options.debug', true);
ArrayHelper::remove($arr, 'options.debug');
ArrayHelper::exists($arr, 'options.debug');

ArrayHelper::index($posts, 'id');                 // [1 => row, ...]
ArrayHelper::map($users, 'id', 'name');           // [1 => 'Ada', ...]
ArrayHelper::getColumn($rows, 'u.name', false);   // ['Ada', ...]

ArrayHelper::merge($defaults, $user);             // 数値キーは追記・文字列キーは再帰マージ
ArrayHelper::multisort($rows, ['age', 'name'], [SORT_DESC, SORT_ASC]); // 破壊的
ArrayHelper::multisortCopy($rows, 'name');        // 非破壊(キー保持)
ArrayHelper::group($posts, 'category');           // ['tech' => [rows...], ...]

ArrayHelper::filter($conf, ['only' => ['app.params.*']]);  // ワイルドカード対応
ArrayHelper::in($needle, $haystack);
ArrayHelper::isAssociative($arr);                 // 全キーが文字列
ArrayHelper::isIndexed($arr);                     // 0..n-1 の連番キー
ArrayHelper::toArray($traversableOrObject);
```

## Json

既定で `< > ' " &` を 16 進ユニコードエスケープ(HTML インジェクション防止)、
`/` とマルチバイト文字はエスケープしません。

```php
Json::encode($data);                         // HTML セーフな JSON
Json::encode($data, JSON_FORCE_OBJECT);
Json::decode($json);                         // 無効入力 -> null(第 3 引数 true で例外)
Json::encode(['data' => new JsonExpression($raw)]);  // 生値の埋め込み
```

## StringHelper

```php
StringHelper::truncate('あいうえお', 4);        // 'あいう…'(文字数・マルチバイト対応)
StringHelper::truncateWords('one two three', 2); // 'one two…'
StringHelper::basename('C:\dir\ファイル.jpg');   // 'ファイル.jpg'
StringHelper::startsWith($s, 'post');           // endsWith / contains もあり
StringHelper::countWords($text);
StringHelper::ordinalize(21);                   // '21st'
StringHelper::uuid();                           // RFC 4122 v4
StringHelper::split('a, b;c', [',', ';']);      // ['a', 'b', 'c']
```

## VarDumper

```php
VarDumper::dump($var);            // 'key => value' 形式の文字列
VarDumper::dump($var, 10, true);  // <pre> + HTML エスケープ付き
VarDumper::export($var);          // eval 可能な形式(スカラー/配列/__set_state)
```

## Html

タグ生成・フォーム要素に加え、モデル連動 (`active*`) 系を備えます。入力名はモデルの `formName()` があれば `Form[attribute]`、無ければ属性名そのまま(id は属性名)。値・ラベル・エラーは `getAttributeValue()` / `getAttributeLabel()` / `getFirstErrors()` から取得します。

Tailwind クラスプリセット: `Html::setTagClasses(...)` で要素種別ごとの既定 class を設定すると、オプションに `class` がない場合に自動付与されます(呼び出し側指定が優先)。

```php
Html::encode($value);
Html::tag('span', '内容', ['class' => 'text-sm']);
Html::a('詳細', 'post/view');                      // 配列 URL は Web Url ヘルパー経由
Html::checkbox('is_public', true, ['label' => '公開']);  // hidden(uncheck) + label 付き

Html::setTagClasses([
    'input' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm',
    'button' => 'rounded-lg bg-sky-600 px-3 py-2 text-white',
]);
Html::textInput('q', $value);        // プリセット class が付く(class 指定時はそちら優先)
Html::csrfField($csrf);              // name=_csrf の hidden(Web\\Html::csrfField と同一契約)

// モデル連動
Html::activeLabel($model, 'title');
Html::activeTextInput($model, 'title');
Html::activeDropDownList($model, 'status', $items, ['prompt' => '--']);
Html::error($model, 'title');        // data-error 属性付き(FormAjax と同一契約)
Html::errorSummary($model);
```

リンク等の URL は `Web\Html::safeUrl()` と同一の規約で `javascript:`/`data:` スキームを無効化します。

`button()` は `type` を強制しません(HTML 既定=submit。フォーム内の保存ボタンはそのままで送信可、キャンセル等には `['type' => 'button']` を指定)。**Soyokaze が生成する CRUD 一式と `example/` アプリのビューも本ヘルパーを使用します**(M66 拡張)。

生成ビュー・コントローラの URL 構築も **`Helpers\Url` を使用**します(M70 拡張): フォーム送信先(`Url::to($route . '/create')` 等)、一覧リンク(`Url::to($route . '/view/' . id)`)。ルーティング変更は UrlResolver の設定に寄せられるため、生成コード側の URL ハードコードを減らせます。

## FileHelper / Ip

```php
FileHelper::normalizePath('/a\\b//c');         // '/a/b/c'
FileHelper::findFiles($dir, ['only' => ['*.php'], 'recursive' => false]);
FileHelper::copyDirectory($src, $dst, ['only' => ['*.php']]);
FileHelper::createDirectory('/deep/path', 0775);
FileHelper::getMimeType($file, null, true);    // finfo + 拡張子フォールバック
FileHelper::localize($messagePath, 'fr');      // messages-fr.php があればそちら

Ip::inRange('192.168.1.10', '192.168.1.*');    // ワイルドカード
Ip::inRange('10.0.0.1', ['10.0.0.0/8', '192.168.1.1']);  // any-of
Ip::inRange('2001:db8::1', '2001:db8::/32');   // IPv6 CIDR
Ip::expandIPv6('2001:db8::1');                 // 完全展開
Ip::toLong('192.168.1.2');                     // 符号なし long(IPv4)
Ip::getUserIP($_SERVER);
```

## Markdown / HtmlPurifier

`composer.json` に `cebe/markdown` と `ezyang/htmlpurifier` を同梱するため、追加インストールは不要です。

```php
Markdown::process($text);            // gfm(既定)
Markdown::process($text, 'extra');   // markdown(gfm/extra/markdown)
Markdown::processParagraph($text);

HtmlPurifier::process($userHtml);    // script 等を除去(既定は安全な要素のみ許可)
HtmlPurifier::process($userHtml, ['HTML.Allowed' => 'b,p']);
HtmlPurifier::setDefaults([...]);    // 框架全体の既定オプション(null で解除)
```

Markdown の出力は**入力を信頼**します。ユーザー入力を表示するときは `HtmlPurifier::process()` を通してください。

## Url

M21 の `Oikaze\Web\Url`(`to()`/`toRoute()`)を委譲しつつ、Yii2 相当の便利メソッドを追加。

```php
Url::to('post/view', ['id' => 42]);   // ルート/配列/相対パス/外部 URL(Web\Url::to と同一契約)
Url::current(['page' => 2]);          // 現在 URL にパラメータをマージ(null で削除)
Url::current();                       // 現在の path?query
Url::current([], absolute: true);     // scheme://host から生成
Url::base();                          // 現在リクエストの scheme://host(なしは '')
Url::home();                          // '/'(resolver 経由)
Url::isRelative('/messages');         // スキーム・// なし = true
```

## Console

CLI コマンド(既存 `src/Console` の Command と併用)で使える ANSI/対話ユーティリティ。

```php
Console::ansiFormat('Error', [Console::FG_RED, Console::BOLD]);
Console::output('done');
Console::error('failed');

Console::prompt('名前?', 'anonymous');   // 空入力時に既定値
Console::confirm('続けますか?', true);
Console::select('選択', ['a' => 'Apple', 'b' => 'Banana'], 'a');
```

テストでは `Console::setStreams($stdin, $stdout, $stderr)` / `Console::resetStreams()` でストリームを差し替えられます。

## FormatConverter

`Formatter` での日付書式指定(ICU ⇔ PHP)の相互変換。

```php
FormatConverter::convertDatePhpToIcu('Y-m-d H:i:s');   // 'yyyy-MM-dd HH:mm:ss'
FormatConverter::convertDateIcuToPhp('yyyy-MM-dd');    // 'Y-m-d'
```

## カスタマイズ

Yii2 流の `BaseXxx` 継承パターンです。`BaseArrayHelper` 等の protected メソッドを
オーバーライドしたクラスを作り、アプリ内ではそのサブクラスを使ってください。

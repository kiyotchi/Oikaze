# 06. バリデーション / フォームモデル

## 目的
Yii2 風の Validator と、API/フォームで共通利用できる FormModel を実装する。

## Validator 構成
```php
namespace Oikaze\Validators;

abstract class Validator {
    public array $attributes = [];
    public ?string $when = null;     // callable条件
    public ?string $scenario = null; // 特定シナリオのみ
    abstract protected function validateValue(mixed $value): ?string; // null=ok, string=message
}
```

### 内蔵バリデータ（初回スコープ）
required, string, integer, boolean, number, email, url, ip, date, match(regex),
inArray, defaultValue, trim, compare, range(min/max), unique(AR検査), file(拡張子/サイズ),
each(配列各要素), filter(コールバック), safe

### 記法（ Yii2 互換）
```php
public function rules(): array {
    return [
        [['name', 'email'], 'required'],
        ['email', 'email'],
        ['age', 'integer', 'min' => 0],
        ['password', 'string', 'min' => 8],
        [['start', 'end'], 'safe'],
    ];
}
```

## 追加バリデータ（M26）

Yii2 相当の主要バリデータを追加済み。`Oikaze\Validators\ValidatorFactory::BUILTIN` 登録キー:
`url` / `ip` / `date` / `datetime` / `time` / `file` / `image` / `exist` / `filter` / `in`（range 別名）/ `captcha`。

```php
public function rules(): array {
    return [
        ['website', 'url', 'defaultScheme' => 'https'],                  // validSchemes / enableIDN
        ['host_ip', 'ip', 'ranges' => ['10.0.0.0/8'], 'notRanges' => ['10.99.0.0/16'], 'network' => true],
        ['from', 'date', 'format' => 'Y/m/d', 'min' => '2020-01-01'],    // datetime / time は既定書式が変わる
        ['avatar', 'file', 'extensions' => ['jpg', 'png'], 'maxSize' => 2 * 1024 * 1024, 'maxFiles' => 3],
        ['photo', 'image', 'minWidth' => 100, 'minHeight' => 100],       // getimagesize（GD 不要）
        ['email', 'exist', 'targetClass' => User::class, 'targetAttribute' => 'email'],
        ['nickname', 'filter', 'filter' => 'trim'],                      // trim/striptags/lowercase/uppercase/callable
        ['status', 'in', 'range' => [1, 2]],                             // range の別名
        ['captcha', 'captcha', 'caseSensitive' => false],
        ['field', 'string', 'min' => 5, 'when' => fn ($model, $attr) => $model->someCondition],
    ];
}
```

- 値の型: `file` / `image` は `Oikaze\Web\UploadedFile`（単体 / 配列）またはローカルパス文字列を検証する。
- `captcha`: ビューで `\Oikaze\Web\Captcha::svg()`（インライン SVG・GD 不要・セッション保存、
  セッションなし環境ではプロセス内ストアにフォールバック）を表示し、確認コードは 1 回正答したら消費する。
- `when`: 共通オプション。コールバック `(ValidatesModel, string $attribute): bool` が false を返す属性はスキップ。
- HTML5 クライアント検証属性: `ValidatableTrait::clientAttributes($attribute)` がルールから
  `required` / `minlength` / `maxlength` / `min` / `max` / `pattern` / `accept` / `step` を合成し、
  `ActiveField`（textInput / passwordInput / textarea）へ自動適用。ビューでの明示オプションが優先。

## FormModel（ActiveRecord と共通トレイト）
```php
abstract class FormModel extends \Oikaze\Base\Component {
    use \Oikaze\Base\HasAttributesTrait;  // attributes(), labels(), attributeLabel()
    public function scenarios(): array { /* ['default' => [...]] */ }
    public function validate(array $attributeNames = [], bool $clearErrors = true): bool;
    public function addError(string $attribute, string $message): void;
    public function errors(): array;  // form用整形 [{attribute: message}]
}
```

- `validate()` 内部は「シナリオフィルタ → バリデータ列適用」。
- API 利用時: `$model->load($request->post(), '')` → `validate()` → 失敗時 `asJson(errors[], 422)`。

## i18n
- メッセージは既定で日本語を内蔵＋ `t($category, $message, $params)` 関数。
- 英語対応はカテゴリ別翻訳ファイル（runtime キャッシュなしでも動くレベルに留める）。

## 実装タスク
- [x] Validator 基底＋シナリオ処理＋エラー収集（＋`when` 条件／`clientAttributes()`）
- [x] 内蔵バリデータ（初回スコープの一式）
- [x] 追加バリデータ: url / ip / date / datetime / time / file / image / exist / filter / in / captcha（+ SVG Captcha ヘルパー）
- [x] FormModel + ValidatableTrait（load/attributeLabels）
- [x] unique バリデータ（AR連携）＋ exist バリデータ
- [x] テスト: 各バリデータの単体テスト（tests/Unit/ValidatorExtensionsTest.php）

## 受け入れ条件
- Yii2 風 `rules()` 記法がそのまま動く
- バリデーション失敗時に人間可読メッセージが属性別に返る

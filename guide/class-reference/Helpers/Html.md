# class Oikaze\Helpers\Html

Html (M66), Yii2 `yii\helpers\Html` style: tag builders, form elements and model-bound active* helpers with a Tailwind class preset ({@see Html::setTagClasses()})

```php
Html extends BaseHtml
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Html::a(string $text, array|string $url, array $attributes = …) : string` | リンク生成(配列 URL は Url ヘルパー経由・javascript:/data: は # )(M66) |
| `Html::activeCheckbox(object $model, string $attribute, array $attributes = …) : string` | See {@see BaseHtml::activeCheckbox}() |
| `Html::activeCheckboxList(object $model, string $attribute, array $items = …, array $attributes = …) : string` | モデル連動 checkbox 群を生成(M66) |
| `Html::activeDropDownList(object $model, string $attribute, array $items = …, array $attributes = …) : string` | モデル連動 select を生成(M66) |
| `Html::activeHiddenInput(object $model, string $attribute, array $attributes = …) : string` | See {@see BaseHtml::activeHiddenInput}() |
| `Html::activeInput(string $type, object $model, string $attribute, array $attributes = …) : string` | See {@see BaseHtml::activeInput}() |
| `Html::activeLabel(object $model, string $attribute, array $attributes = …) : string` | モデル属性ラベルの label タグを生成(M66) |
| `Html::activePasswordInput(object $model, string $attribute, array $attributes = …) : string` | See {@see BaseHtml::activePasswordInput}() |
| `Html::activeRadioList(object $model, string $attribute, array $items = …, array $attributes = …) : string` | See {@see BaseHtml::activeRadioList}() |
| `Html::activeTextInput(object $model, string $attribute, array $attributes = …) : string` | モデル連動 input を生成(getInputName/Id 規約)(M66) |
| `Html::activeTextarea(object $model, string $attribute, array $attributes = …) : string` | See {@see BaseHtml::activeTextarea}() |
| `Html::addClass(array $options, array|string $class) : void` | See {@see BaseHtml::addClass}() |
| `Html::beginForm(string $action = '', string $method = 'post', array $attributes = …) : string` | form開始タグ(csrfToken オプションで hidden CSRF 付き)(M66) |
| `Html::beginTag(string $name, array $attributes = …) : string` | See {@see BaseHtml::beginTag}() |
| `Html::button(string $text, array $attributes = …) : string` | See {@see BaseHtml::button}() |
| `Html::checkbox(string $name, bool $checked = false, array $attributes = …) : string` | checkbox 生成(hidden uncheck + label 付き)(M66) |
| `Html::checkboxList(string $name, array|string|int $selection = …, array $items = …, array $attributes = …) : string` | checkbox 群を label 付きで生成(item コールバック可)(M66) |
| `Html::csrfField(string $token, array $attributes = …) : string` | CSRF トークン用の hidden input を返す |
| `Html::decode(string $string) : string` | See {@see BaseHtml::decode}() |
| `Html::dropDownList(string $name, array|string|int $selection = …, array $items = …, array $attributes = …) : string` | select+option 生成(prompt 対応)(M66) |
| `Html::encode(Stringable|string|int|float|null $value, bool $doubleEncode = true) : string` | HTML エンティティにエンコード(double_encode 制御可)(M66) |
| `Html::endForm() : string` | See {@see BaseHtml::endForm}() |
| `Html::endTag(string $name) : string` | See {@see BaseHtml::endTag}() |
| `Html::error(object $model, string $attribute, array $attributes = …) : string` | 属性の最初のエラーを data-error 付き <p> で出力(M66) |
| `Html::errorSummary(object|array $models, array $attributes = …) : string` | モデル群のエラーサマリ(list)を出力(M66) |
| `Html::getAttributeLabel(object $model, string $attribute) : string` | See {@see BaseHtml::getAttributeLabel}() |
| `Html::getAttributeValue(object $model, string $attribute) : mixed` | See {@see BaseHtml::getAttributeValue}() |
| `Html::getFirstError(object $model, string $attribute) : ?string` | See {@see BaseHtml::getFirstError}() |
| `Html::getInputId(object $model, string $attribute) : string` | See {@see BaseHtml::getInputId}() |
| `Html::getInputName(object $model, string $attribute) : string` | See {@see BaseHtml::getInputName}() |
| `Html::getTagClasses() : array` | See {@see BaseHtml::getTagClasses}() |
| `Html::hiddenInput(string $name, ?string $value = null, array $attributes = …) : string` | See {@see BaseHtml::hiddenInput}() |
| `Html::img(string $src, array $attributes = …) : string` | See {@see BaseHtml::img}() |
| `Html::input(string $type, string $name, ?string $value = null, array $attributes = …) : string` | <input> タグの生成(Web\Html は属性配列版 / Helpers\Html はタイプ指定版)(M66) |
| `Html::label(string $text, ?string $for = null, array $attributes = …) : string` | See {@see BaseHtml::label}() |
| `Html::mailto(string $text, string $email, array $attributes = …) : string` | See {@see BaseHtml::mailto}() |
| `Html::ol(array $items, array $attributes = …) : string` | See {@see BaseHtml::ol}() |
| `Html::passwordInput(string $name, ?string $value = null, array $attributes = …) : string` | See {@see BaseHtml::passwordInput}() |
| `Html::radio(string $name, bool $checked = false, array $attributes = …) : string` | See {@see BaseHtml::radio}() |
| `Html::radioList(string $name, array|string|int $selection = …, array $items = …, array $attributes = …) : string` | See {@see BaseHtml::radioList}() |
| `Html::removeClass(array $options, array|string $classes) : void` | See {@see BaseHtml::removeClass}() |
| `Html::renderTagAttributes(array $attributes) : string` | See {@see BaseHtml::renderTagAttributes}() |
| `Html::resetButton(string $text = 'Reset', array $attributes = …) : string` | See {@see BaseHtml::resetButton}() |
| `Html::safeUrl(string $url) : string` | javascript:/vbscript:/data: を無効化する(M66) |
| `Html::setTagClasses(array $map) : void` | 要素種別ごとの Tailwind クラスプリセットを設定(M66) |
| `Html::submitButton(string $text = 'Submit', array $attributes = …) : string` | See {@see BaseHtml::submitButton}() |
| `Html::tag(string $name, string $content = '', array $attributes = …) : string` | 任意タグを生成(void 要素は自己完結)(M66) |
| `Html::textInput(string $name, ?string $value = null, array $attributes = …) : string` | See {@see BaseHtml::textInput}() |
| `Html::textarea(string $name, ?string $value = null, array $attributes = …) : string` | See {@see BaseHtml::textarea}() |
| `Html::ul(array $items, array $attributes = …) : string` | See {@see BaseHtml::ul}() |
| `Html::url(array|string $url) : string` | See {@see BaseHtml::url}() |

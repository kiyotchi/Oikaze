<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Html (M66), Yii2 `yii\helpers\Html` style: tag builders, form elements and
 * model-bound active* helpers with a Tailwind class preset
 * ({@see Html::setTagClasses()}).
 *
 * Subclass and override the protected methods of {@see BaseHtml} to customize.
 */
final class Html extends BaseHtml
{
    /**
     * See {@see BaseHtml::encode}().
     */
    public static function encode(string|\Stringable|int|float|null $value, bool $doubleEncode = true): string
    {
        return parent::encode($value, $doubleEncode);
    }

    /**
     * See {@see BaseHtml::decode}().
     */
    public static function decode(string $string): string
    {
        return parent::decode($string);
    }

    /**
     * See {@see BaseHtml::tag}().
     * @param array<string, mixed> $attributes
     */
    public static function tag(string $name, string $content = '', array $attributes = []): string
    {
        return parent::tag($name, $content, $attributes);
    }

    /**
     * See {@see BaseHtml::beginTag}().
     * @param array<string, mixed> $attributes
     */
    public static function beginTag(string $name, array $attributes = []): string
    {
        return parent::beginTag($name, $attributes);
    }

    /**
     * See {@see BaseHtml::endTag}().
     */
    public static function endTag(string $name): string
    {
        return parent::endTag($name);
    }

    /**
     * See {@see BaseHtml::renderTagAttributes}().
     * @param array<string, mixed> $attributes
     * @return string the attribute string (leading space included)
     */
    public static function renderTagAttributes(array $attributes): string
    {
        return parent::renderTagAttributes($attributes);
    }

    /**
     * See {@see BaseHtml::addClass}().
     * @param array<string, mixed> $options
     * @param string|list<string> $class
     */
    public static function addClass(array &$options, string|array $class): void
    {
        parent::addClass($options, $class);
    }

    /**
     * See {@see BaseHtml::removeClass}().
     * @param array<string, mixed> $options
     * @param string|list<string> $classes
     */
    public static function removeClass(array &$options, string|array $classes): void
    {
        parent::removeClass($options, $classes);
    }

    /**
     * See {@see BaseHtml::setTagClasses}().
     * @param array<string, string> $map element type => class list
     */
    public static function setTagClasses(array $map): void
    {
        parent::setTagClasses($map);
    }

    /**
     * See {@see BaseHtml::getTagClasses}().
     * @return array<string, string>
     */
    public static function getTagClasses(): array
    {
        return parent::getTagClasses();
    }

    /**
     * See {@see BaseHtml::a}().
     * @param string|array<int|string, mixed> $url
     * @param array<string, mixed> $attributes
     */
    public static function a(string $text, string|array $url, array $attributes = []): string
    {
        return parent::a($text, $url, $attributes);
    }

    /**
     * See {@see BaseHtml::img}().
     * @param array<string, mixed> $attributes
     */
    public static function img(string $src, array $attributes = []): string
    {
        return parent::img($src, $attributes);
    }

    /**
     * See {@see BaseHtml::mailto}().
     * @param array<string, mixed> $attributes
     */
    public static function mailto(string $text, string $email, array $attributes = []): string
    {
        return parent::mailto($text, $email, $attributes);
    }

    /**
     * See {@see BaseHtml::label}().
     * @param array<string, mixed> $attributes
     */
    public static function label(string $text, ?string $for = null, array $attributes = []): string
    {
        return parent::label($text, $for, $attributes);
    }

    /**
     * See {@see BaseHtml::button}().
     * @param array<string, mixed> $attributes
     */
    public static function button(string $text, array $attributes = []): string
    {
        return parent::button($text, $attributes);
    }

    /**
     * See {@see BaseHtml::submitButton}().
     * @param array<string, mixed> $attributes
     */
    public static function submitButton(string $text = 'Submit', array $attributes = []): string
    {
        return parent::submitButton($text, $attributes);
    }

    /**
     * See {@see BaseHtml::resetButton}().
     * @param array<string, mixed> $attributes
     */
    public static function resetButton(string $text = 'Reset', array $attributes = []): string
    {
        return parent::resetButton($text, $attributes);
    }

    /**
     * See {@see BaseHtml::input}().
     * @param array<string, mixed> $attributes
     */
    public static function input(string $type, string $name, ?string $value = null, array $attributes = []): string
    {
        return parent::input($type, $name, $value, $attributes);
    }

    /**
     * See {@see BaseHtml::hiddenInput}().
     * @param array<string, mixed> $attributes
     */
    public static function hiddenInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return parent::hiddenInput($name, $value, $attributes);
    }

    /**
     * See {@see BaseHtml::textInput}().
     * @param array<string, mixed> $attributes
     */
    public static function textInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return parent::textInput($name, $value, $attributes);
    }

    /**
     * See {@see BaseHtml::passwordInput}().
     * @param array<string, mixed> $attributes
     */
    public static function passwordInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return parent::passwordInput($name, $value, $attributes);
    }

    /**
     * See {@see BaseHtml::textarea}().
     * @param array<string, mixed> $attributes
     */
    public static function textarea(string $name, ?string $value = null, array $attributes = []): string
    {
        return parent::textarea($name, $value, $attributes);
    }

    /**
     * See {@see BaseHtml::checkbox}().
     * @param array<string, mixed> $attributes
     */
    public static function checkbox(string $name, bool $checked = false, array $attributes = []): string
    {
        return parent::checkbox($name, $checked, $attributes);
    }

    /**
     * See {@see BaseHtml::radio}().
     * @param array<string, mixed> $attributes
     */
    public static function radio(string $name, bool $checked = false, array $attributes = []): string
    {
        return parent::radio($name, $checked, $attributes);
    }

    /**
     * See {@see BaseHtml::dropDownList}().
     * @param string|int|list<string|int> $selection
     * @param array<int|string, string> $items
     * @param array<string, mixed> $attributes
     */
    public static function dropDownList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        return parent::dropDownList($name, $selection, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::checkboxList}().
     * @param list<string|int> $selection
     * @param array<int|string, string|int> $items
     * @param array<string, mixed> $attributes
     */
    public static function checkboxList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        return parent::checkboxList($name, $selection, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::radioList}().
     * @param list<string|int> $selection
     * @param array<int|string, string|int> $items
     * @param array<string, mixed> $attributes
     */
    public static function radioList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        return parent::radioList($name, $selection, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::csrfField}().
     *
     * @param array<string, mixed> $attributes
     */
    public static function csrfField(string $token, array $attributes = []): string
    {
        return parent::csrfField($token, $attributes);
    }

    /**
     * See {@see BaseHtml::beginForm}().
     * @param array<string, mixed> $attributes
     */
    public static function beginForm(string $action = '', string $method = 'post', array $attributes = []): string
    {
        return parent::beginForm($action, $method, $attributes);
    }

    /**
     * See {@see BaseHtml::endForm}().
     */
    public static function endForm(): string
    {
        return parent::endForm();
    }

    /**
     * See {@see BaseHtml::ul}().
     * @param array<int|string, mixed> $items
     * @param array<string, mixed> $attributes
     */
    public static function ul(array $items, array $attributes = []): string
    {
        return parent::ul($items, $attributes);
    }

    /**
     * See {@see BaseHtml::ol}().
     * @param array<int|string, mixed> $items
     * @param array<string, mixed> $attributes
     */
    public static function ol(array $items, array $attributes = []): string
    {
        return parent::ol($items, $attributes);
    }

    /**
     * See {@see BaseHtml::getInputName}().
     */
    public static function getInputName(object $model, string $attribute): string
    {
        return parent::getInputName($model, $attribute);
    }

    /**
     * See {@see BaseHtml::getInputId}().
     */
    public static function getInputId(object $model, string $attribute): string
    {
        return parent::getInputId($model, $attribute);
    }

    /**
     * See {@see BaseHtml::getAttributeValue}().
     */
    public static function getAttributeValue(object $model, string $attribute): mixed
    {
        return parent::getAttributeValue($model, $attribute);
    }

    /**
     * See {@see BaseHtml::getAttributeLabel}().
     */
    public static function getAttributeLabel(object $model, string $attribute): string
    {
        return parent::getAttributeLabel($model, $attribute);
    }

    /**
     * See {@see BaseHtml::getFirstError}().
     */
    public static function getFirstError(object $model, string $attribute): ?string
    {
        return parent::getFirstError($model, $attribute);
    }

    /**
     * See {@see BaseHtml::activeLabel}().
     * @param array<string, mixed> $attributes
     */
    public static function activeLabel(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeLabel($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeInput}().
     * @param array<string, mixed> $attributes
     */
    public static function activeInput(string $type, object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeInput($type, $model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeTextInput}().
     * @param array<string, mixed> $attributes
     */
    public static function activeTextInput(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeTextInput($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activePasswordInput}().
     * @param array<string, mixed> $attributes
     */
    public static function activePasswordInput(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activePasswordInput($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeHiddenInput}().
     * @param array<string, mixed> $attributes
     */
    public static function activeHiddenInput(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeHiddenInput($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeTextarea}().
     * @param array<string, mixed> $attributes
     */
    public static function activeTextarea(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeTextarea($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeDropDownList}().
     * @param array<int|string, string> $items
     * @param array<string, mixed> $attributes
     */
    public static function activeDropDownList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        return parent::activeDropDownList($model, $attribute, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::activeCheckbox}().
     * @param array<string, mixed> $attributes
     */
    public static function activeCheckbox(object $model, string $attribute, array $attributes = []): string
    {
        return parent::activeCheckbox($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::activeCheckboxList}().
     * @param array<int|string, string> $items
     * @param array<string, mixed> $attributes
     */
    public static function activeCheckboxList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        return parent::activeCheckboxList($model, $attribute, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::activeRadioList}().
     * @param array<int|string, string> $items
     * @param array<string, mixed> $attributes
     */
    public static function activeRadioList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        return parent::activeRadioList($model, $attribute, $items, $attributes);
    }

    /**
     * See {@see BaseHtml::error}().
     * @param array<string, mixed> $attributes
     */
    public static function error(object $model, string $attribute, array $attributes = []): string
    {
        return parent::error($model, $attribute, $attributes);
    }

    /**
     * See {@see BaseHtml::errorSummary}().
     * @param object|array<int, object> $models model or model list
     * @param array<string, mixed> $attributes
     */
    public static function errorSummary(object|array $models, array $attributes = []): string
    {
        return parent::errorSummary($models, $attributes);
    }

    /**
     * See {@see BaseHtml::safeUrl}().
     */
    public static function safeUrl(string $url): string
    {
        return parent::safeUrl($url);
    }

    /**
     * See {@see BaseHtml::url}().
     * @param string|array<int|string, mixed> $url
     */
    public static function url(string|array $url): string
    {
        return parent::url($url);
    }

}

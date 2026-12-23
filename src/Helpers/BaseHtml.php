<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for Html (M66), Yii2 `BaseHtml` style.
 *
 * Tag/element builders with a Tailwind class preset: when an element type has
 * a preset class ({@see setTagClasses()}) and the caller did not pass a
 * `class` option, the preset is injected. {@see \Oikaze\Web\Html} remains the
 * compact internal tag builder used by framework views; this helper is the
 * full Yii2-compatible API for application and generated views.
 */
class BaseHtml
{
    /**
     * @var array<string, string> element type => Tailwind classes, applied when
     *  the options carry no `class`. Keys used by this helper: `input`,
     *  `textarea`, `select`, `button`, `a`, `label`, `checkbox`, `radio`,
     *  `error`, `hint`.
     */
    protected static array $tagClasses = [];

    /**
     * Sets Tailwind class presets per element type; `null` clears all.
     *
     * @param array<string, string> $map element type => class list
     */
    public static function setTagClasses(array $map): void
    {
        static::$tagClasses = $map;
    }

    /**
     * Returns the current Tailwind class presets.
     *
     * @return array<string, string>
     */
    public static function getTagClasses(): array
    {
        return static::$tagClasses;
    }

    /**
     * Encodes special characters into HTML entities (double-encode on by default).
     */
    protected static function encode(string|\Stringable|int|float|null $value, bool $doubleEncode = true): string
    {
        return htmlspecialchars(
            $value === null ? '' : (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
            $doubleEncode,
        );
    }

    /**
     * Decodes HTML entities back to characters.
     */
    protected static function decode(string $string): string
    {
        return html_entity_decode($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Returns `true` when `$name` is a self-closing (void) HTML element.
     */
    protected static function isVoidElement(string $name): bool
    {
        return in_array(strtolower($name), [
            'br', 'hr', 'img', 'input', 'meta', 'link', 'source', 'area', 'col', 'embed', 'track', 'wbr',
        ], true);
    }

    /**
     * Renders tag attributes (`renderTagAttributes`) with the conventions:
     * `false`/`null` drops the attribute, `true` renders a bare attribute,
     * arrays of strings join with a space (useful for `data-*` list values).
     *
     * @param array<string, mixed> $attributes
     */
    protected static function renderTagAttributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $html .= ' ' . strtolower($name);
            if ($value === true) {
                continue;
            }
            if (is_array($value)) {
                $value = implode(' ', array_map('strval', $value));
            }
            $html .= '="' . static::encode((string) $value) . '"';
        }

        return $html;
    }

    /**
     * Renders an HTML tag with content.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function tag(string $name, string $content = '', array $attributes = []): string
    {
        if ($content === '' && static::isVoidElement($name)) {
            return '<' . $name . static::renderTagAttributes($attributes) . '>';
        }

        return '<' . $name . static::renderTagAttributes($attributes) . '>'
            . $content
            . '</' . $name . '>';
    }

    /**
     * Renders the opening tag of an HTML element.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function beginTag(string $name, array $attributes = []): string
    {
        return '<' . $name . static::renderTagAttributes($attributes) . '>';
    }

    /**
     * Renders the closing tag of an HTML element.
     */
    protected static function endTag(string $name): string
    {
        return '</' . $name . '>';
    }

    /**
     * Adds one or more CSS classes to the `class` option (by reference).
     *
     * @param array<string, mixed> $options
     * @param string|list<string> $class
     */
    protected static function addClass(array &$options, string|array $class): void
    {
        if (isset($options['class']) && is_string($options['class'])) {
            if ($class === '') {
                return;
            }
            $existing = preg_split('/\s+/', trim($options['class'])) ?: [];
            $new = is_array($class) ? $class : [$class];
            $options['class'] = implode(' ', array_unique(array_merge($existing, $new)));

            return;
        }
        $options['class'] = is_array($class) ? implode(' ', $class) : $class;
    }

    /**
     * Removes the given CSS classes from the `class` option (by reference).
     *
     * @param array<string, mixed> $options
     * @param string|list<string> $classes
     */
    protected static function removeClass(array &$options, string|array $classes): void
    {
        $current = isset($options['class']) && is_string($options['class']) ? preg_split('/\s+/', trim($options['class'])) ?: [] : [];
        $drop = is_array($classes) ? $classes : [$classes];
        $options['class'] = implode(' ', array_values(array_diff($current, $drop)));
    }

    /**
     * Injects the Tailwind preset for `$type` when no `class` is set.
     *
     * @param array<string, mixed> $options
     */
    protected static function applyPreset(array &$options, string $type): void
    {
        $preset = static::$tagClasses[$type] ?? null;
        if ($preset !== null && !isset($options['class'])) {
            $options['class'] = $preset;
        }
    }

    /**
     * Renders a hyperlink. An array URL is resolved via the Web Url helper.
     *
     * @param string $text link text (encoded)
     * @param string|array<int|string, mixed> $url URL string or route array
     * @param array<string, mixed> $attributes
     */
    protected static function a(string $text, string|array $url, array $attributes = []): string
    {
        return static::tag('a', static::encode($text), [
            'href' => static::safeUrl(static::url($url)),
        ] + $attributes);
    }

    /**
     * Renders an `<img>` tag.
     *
     * @param string $src image URL
     * @param array<string, mixed> $attributes
     */
    protected static function img(string $src, array $attributes = []): string
    {
        return static::tag('img', '', ['src' => static::safeUrl($src)] + $attributes);
    }

    /**
     * Renders a `mailto:` hyperlink.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function mailto(string $text, string $email, array $attributes = []): string
    {
        return static::tag('a', static::encode($text), ['href' => 'mailto:' . $email] + $attributes);
    }

    /**
     * Renders a button. `$attributes['tag']` switches the element
     * (default `button`; use `a` for link buttons).
     *
     * @param array<string, mixed> $attributes
     */
    protected static function button(string $text, array $attributes = []): string
    {
        $tag = is_string($attributes['tag'] ?? null) ? $attributes['tag'] : 'button';
        unset($attributes['tag']);
        if ($tag !== 'button') {
            return static::tag($tag, static::encode($text), $attributes);
        }
        static::applyPreset($attributes, 'button');
        // type は強制しない(HTML 既定 = submit。Yii2 と同じく呼び出し側が決める)
        if (!isset($attributes['type'])) {
            return static::tag('button', static::encode($text), $attributes);
        }

        return static::tag('button', static::encode($text), ['type' => $attributes['type']] + $attributes);
    }

    /**
     * Renders a submit button.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function submitButton(string $text = 'Submit', array $attributes = []): string
    {
        static::applyPreset($attributes, 'button');
        unset($attributes['tag']);

        return static::tag('button', static::encode($text), ['type' => 'submit'] + $attributes);
    }

    /**
     * Renders a reset button.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function resetButton(string $text = 'Reset', array $attributes = []): string
    {
        static::applyPreset($attributes, 'button');
        unset($attributes['tag']);

        return static::tag('button', static::encode($text), ['type' => 'reset'] + $attributes);
    }

    /**
     * Renders an input tag of the given type.
     *
     * @param string $type input type
     * @param string $name input name
     * @param string|null $value input value
     * @param array<string, mixed> $attributes
     */
    protected static function input(string $type, string $name, ?string $value = null, array $attributes = []): string
    {
        static::applyPreset($attributes, 'input');

        return static::tag('input', '', ['type' => $type, 'name' => $name, 'value' => $value] + $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function hiddenInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return static::input('hidden', $name, $value, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function textInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return static::input('text', $name, $value, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function passwordInput(string $name, ?string $value = null, array $attributes = []): string
    {
        return static::input('password', $name, $value, $attributes);
    }

    /**
     * Renders a textarea.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function textarea(string $name, ?string $value = null, array $attributes = []): string
    {
        static::applyPreset($attributes, 'textarea');

        return static::tag('textarea', static::encode($value ?? ''), ['name' => $name, 'rows' => 3] + $attributes);
    }

    /**
     * Renders a checkbox. With a `label` attribute, the input is wrapped in a
     * label; a hidden `uncheck` input is emitted when `uncheck` is not `false`.
     *
     * @param bool $checked whether checked
     * @param array<string, mixed> $attributes `label`, `labelAttributes`, `uncheck`, `value`
     */
    protected static function checkbox(string $name, bool $checked = false, array $attributes = []): string
    {
        return static::booleanInput('checkbox', $name, $checked, $attributes);
    }

    /**
     * Renders a radio button (see {@see checkbox()}).
     *
     * @param bool $checked whether checked
     * @param array<string, mixed> $attributes
     */
    protected static function radio(string $name, bool $checked = false, array $attributes = []): string
    {
        return static::booleanInput('radio', $name, $checked, $attributes);
    }

    /**
     * Shared implementation of {@see checkbox()} / {@see radio()}.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function booleanInput(string $type, string $name, bool $checked, array $attributes): string
    {
        $label = null;
        $labelAttributes = [];
        $uncheck = true;
        if (array_key_exists('label', $attributes)) {
            $label = is_scalar($attributes['label']) ? (string) $attributes['label'] : null;
            unset($attributes['label']);
        }
        if (isset($attributes['labelAttributes']) && is_array($attributes['labelAttributes'])) {
            $labelAttributes = $attributes['labelAttributes'];
            unset($attributes['labelAttributes']);
        }
        if (is_string($attributes['uncheck'] ?? null)) {
            $uncheck = $attributes['uncheck'];
        } elseif (array_key_exists('uncheck', $attributes) && $attributes['uncheck'] === false) {
            $uncheck = false;
        }
        unset($attributes['uncheck']);

        $value = isset($attributes['value']) && is_string($attributes['value']) ? $attributes['value'] : '1';
        static::applyPreset($attributes, $type);
        $input = static::tag('input', '', [
            'type' => $type,
            'name' => $name,
            'value' => $value,
        ] + ($checked ? ['checked' => true] : []) + $attributes);

        $html = '';
        if ($uncheck !== false && $type === 'checkbox') {
            $html .= static::hiddenInput($name, is_string($uncheck) ? $uncheck : '0');
        }
        if ($label !== null) {
            static::applyPreset($labelAttributes, 'label');
            $html .= static::tag('label', $input . static::encode($label), $labelAttributes);
        } else {
            $html .= $input;
        }

        return $html;
    }

    /**
     * Renders a `<select>` dropdown.
     *
     * @param string $name input name
     * @param string|int|list<string|int> $selection selected value(s)
     * @param array<int|string, string> $items value => label
     * @param array<string, mixed> $attributes `prompt` renders a first disabled option
     */
    protected static function dropDownList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        static::applyPreset($attributes, 'select');
        $selections = array_map('strval', is_array($selection) ? $selection : [$selection]);

        $optionTags = '';
        $prompt = $attributes['prompt'] ?? null;
        if (is_string($prompt)) {
            unset($attributes['prompt']);
            $optionTags .= static::tag('option', static::encode($prompt), ['value' => '']);
        } elseif (isset($attributes['prompt'])) {
            unset($attributes['prompt']);
        }
        foreach ($items as $value => $text) {
            $optionAttributes = ['value' => (string) $value];
            if (in_array((string) $value, $selections, true)) {
                $optionAttributes['selected'] = true;
            }
            $optionTags .= static::tag('option', static::encode((string) $text), $optionAttributes);
        }

        return static::tag('select', $optionTags, ['name' => $name] + $attributes);
    }

    /**
     * Renders a list of checkboxes sharing `$name` (as `name[]`).
     *
     * @param string $name shared name (rendered as `name[]`)
     * @param string|int|list<string|int> $selection selected value(s)
     * @param array<int|string, string|int> $items value => label
     * @param array<string, mixed> $attributes `tag` wrapper (default `div`),
     *  `item` callable `fn(string $index, string $label, string $name, bool $checked): string`
     */
    protected static function checkboxList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        return static::listInputs('checkbox', $name, $selection, $items, $attributes);
    }

    /**
     * Renders a list of radio buttons sharing `$name`.
     *
     * @param string $name shared name
     * @param string|int|list<string|int> $selection selected value
     * @param array<int|string, string|int> $items value => label
     * @param array<string, mixed> $attributes see {@see checkboxList()}
     */
    protected static function radioList(string $name, string|int|array $selection = [], array $items = [], array $attributes = []): string
    {
        return static::listInputs('radio', $name, $selection, $items, $attributes);
    }

    /**
     * Shared implementation of {@see checkboxList()} / {@see radioList()}.
     *
     * @param list<string|int> $selection
     * @param array<int|string, string|int> $items
     * @param array<string, mixed> $attributes
     */
    protected static function listInputs(string $type, string $name, string|int|array $selection, array $items, array $attributes): string
    {
        $selections = array_map('strval', is_array($selection) ? $selection : [$selection]);
        $item = $attributes['item'] ?? null;
        unset($attributes['item']);
        $tag = is_string($attributes['tag'] ?? null) ? $attributes['tag'] : 'div';
        unset($attributes['tag']);
        $separator = is_string($attributes['separator'] ?? null) ? $attributes['separator'] : "\n";
        unset($attributes['separator']);

        $lines = [];
        $counter = 0;
        foreach ($items as $value => $label) {
            $valueString = (string) $value;
            $checked = in_array($valueString, $selections, true);
            $inputName = $type === 'checkbox' ? $name . '[]' : $name;
            if ($item instanceof \Closure) {
                $lines[] = (string) $item((string) $counter, (string) $label, $inputName, $checked, $valueString);
            } else {
                $inputAttributes = ['type' => $type, 'name' => $inputName, 'value' => $valueString]
                    + ($checked ? ['checked' => true] : [])
                    + $attributes;
                $labelAttributes = [];
                static::applyPreset($labelAttributes, 'label');
                $lines[] = static::tag('label',
                    static::tag('input', '', $inputAttributes) . static::encode((string) $label),
                    $labelAttributes,
                );
            }
            ++$counter;
        }

        return static::tag($tag, implode($separator, $lines), $attributes);
    }

    /**
     * Hidden CSRF token field (name `_csrf`, matched by CsrfMiddleware) —
     * same contract as {@see \Oikaze\Web\Html::csrfField()}.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function csrfField(string $token, array $attributes = []): string
    {
        return static::hiddenInput('_csrf', $token, $attributes);
    }

    /**
     * Renders a `<form>` opening tag with a hidden CSRF input when a token is
     * given in `$attributes['csrfToken']`.
     *
     * @param string $action form action URL
     * @param string $method HTTP method
     * @param array<string, mixed> $attributes
     */
    protected static function beginForm(string $action = '', string $method = 'post', array $attributes = []): string
    {
        $csrfToken = null;
        if (isset($attributes['csrfToken']) && is_string($attributes['csrfToken'])) {
            $csrfToken = $attributes['csrfToken'];
            unset($attributes['csrfToken']);
        }
        $html = '<form action="' . static::encode(static::safeUrl($action)) . '" method="' . static::encode($method) . '"'
            . static::renderTagAttributes($attributes) . '>';
        if ($csrfToken !== null) {
            $html .= static::hiddenInput('_csrf', $csrfToken);
        }

        return $html;
    }

    /**
     * Renders a `<form>` closing tag.
     */
    protected static function endForm(): string
    {
        return '</form>';
    }

    /**
     * Renders an unordered list. `$items` may be plain strings or
     * `['label' => 'url']` pairs rendered as links.
     *
     * @param array<int|string, mixed> $items
     * @param array<string, mixed> $attributes
     */
    protected static function ul(array $items, array $attributes = []): string
    {
        return static::listTag('ul', $items, $attributes);
    }

    /**
     * Renders an ordered list (see {@see ul()}).
     *
     * @param array<int|string, mixed> $items
     * @param array<string, mixed> $attributes
     */
    protected static function ol(array $items, array $attributes = []): string
    {
        return static::listTag('ol', $items, $attributes);
    }

    /**
     * Shared implementation of {@see ul()} / {@see ol()}.
     *
     * @param array<int|string, mixed> $items
     * @param array<string, mixed> $attributes
     */
    protected static function listTag(string $tag, array $items, array $attributes): string
    {
        $html = '';
        foreach ($items as $key => $item) {
            if (is_string($item) && is_string($key) && $key !== '' && preg_match('/^(https?:|mailto:|\/|#)/i', $item) === 1) {
                // ['label' => 'url'] pair
                $html .= static::tag('li', static::a($key, $item));
            } else {
                $html .= static::tag('li', static::encode(is_scalar($item) ? (string) $item : ''));
            }
        }

        return static::tag($tag, $html, $attributes);
    }

    // ---- model-bound (`active*`) helpers ----------------------------------

    /**
     * Generates the input name for a model attribute: `FormName[attribute]`
     * when the model provides a non-empty `formName()`, else `attribute`.
     */
    protected static function getInputName(object $model, string $attribute): string
    {
        if (method_exists($model, 'formName')) {
            $form = (string) $model->formName();
            if ($form !== '') {
                return $form . '[' . $attribute . ']';
            }
        }

        return $attribute;
    }

    /**
     * Generates a usable input id for a model attribute (`profile.name` -> `profile-name`).
     */
    protected static function getInputId(object $model, string $attribute): string
    {
        return str_replace(['[', '.', ']', ' '], ['', '-', '', ''], strtolower($attribute));
    }

    /**
     * Reads an attribute value from a model (`getAttributeValue`, then public property).
     */
    protected static function getAttributeValue(object $model, string $attribute): mixed
    {
        if (method_exists($model, 'getAttributeValue')) {
            return $model->getAttributeValue($attribute);
        }

        return $model->{$attribute} ?? null;
    }

    /**
     * Reads an attribute label from a model (`getAttributeLabel`, else the attribute name).
     */
    protected static function getAttributeLabel(object $model, string $attribute): string
    {
        if (method_exists($model, 'getAttributeLabel')) {
            return (string) $model->getAttributeLabel($attribute);
        }

        return $attribute;
    }

    /**
     * Reads the first validation error message of an attribute.
     */
    protected static function getFirstError(object $model, string $attribute): ?string
    {
        if (!method_exists($model, 'getFirstErrors')) {
            return null;
        }
        /**
         * @var array<string, string> $errors
         */
        $errors = $model->getFirstErrors();

        return $errors[$attribute] ?? null;
    }

    /**
     * Renders a `<label>` with encoded text.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function label(string $text, ?string $for = null, array $attributes = []): string
    {
        static::applyPreset($attributes, 'label');

        return static::tag('label', static::encode($text), ($for !== null ? ['for' => $for] : []) + $attributes);
    }

    /**
     * Renders an `<label>` bound to a model attribute.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function activeLabel(object $model, string $attribute, array $attributes = []): string
    {
        static::applyPreset($attributes, 'label');
        return static::label(static::getAttributeLabel($model, $attribute), static::getInputId($model, $attribute), $attributes);
    }

    /**
     * Renders an input of `$type` bound to a model attribute.
     *
     * @param array<string, mixed> $attributes
     */
    protected static function activeInput(string $type, object $model, string $attribute, array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);

        return static::input($type, static::getInputName($model, $attribute), (string) static::getAttributeValue($model, $attribute), $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function activeTextInput(object $model, string $attribute, array $attributes = []): string
    {
        return static::activeInput('text', $model, $attribute, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function activePasswordInput(object $model, string $attribute, array $attributes = []): string
    {
        return static::activeInput('password', $model, $attribute, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function activeHiddenInput(object $model, string $attribute, array $attributes = []): string
    {
        return static::activeInput('hidden', $model, $attribute, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function activeTextarea(object $model, string $attribute, array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);

        return static::textarea(static::getInputName($model, $attribute), (string) static::getAttributeValue($model, $attribute), $attributes);
    }

    /**
     * @param array<int|string, string> $items value => label
     * @param array<string, mixed> $attributes
     */
    protected static function activeDropDownList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);
        $value = static::getAttributeValue($model, $attribute);

        return static::dropDownList(
            static::getInputName($model, $attribute),
            is_scalar($value) ? (string) $value : '',
            $items,
            $attributes,
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected static function activeCheckbox(object $model, string $attribute, array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);
        $value = static::getAttributeValue($model, $attribute);

        return static::checkbox(static::getInputName($model, $attribute), (bool) $value, $attributes);
    }

    /**
     * @param array<int|string, string> $items value => label
     * @param array<string, mixed> $attributes
     */
    protected static function activeCheckboxList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);
        $value = static::getAttributeValue($model, $attribute);
        $selection = [];
        if (is_iterable($value)) {
            foreach ($value as $item) {
                if (is_scalar($item) || $item === null) {
                    $selection[] = (string) $item;
                }
            }
        } elseif (is_scalar($value)) {
            $selection = [(string) $value];
        }

        return static::checkboxList(static::getInputName($model, $attribute), $selection, $items, $attributes);
    }

    /**
     * @param array<int|string, string> $items value => label
     * @param array<string, mixed> $attributes
     */
    protected static function activeRadioList(object $model, string $attribute, array $items = [], array $attributes = []): string
    {
        $attributes = static::activeDefaults($model, $attribute, $attributes);
        $value = static::getAttributeValue($model, $attribute);
        $selection = is_scalar($value) ? [(string) $value] : [];

        return static::radioList(static::getInputName($model, $attribute), $selection, $items, $attributes);
    }

    /**
     * Merges the id default into `$attributes` for an active input.
     *
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    protected static function activeDefaults(object $model, string $attribute, array $attributes): array
    {
        if (!isset($attributes['id'])) {
            $attributes['id'] = static::getInputId($model, $attribute);
        }

        return $attributes;
    }

    /**
     * Renders the first validation error of an attribute as `<p class="...">`
     * (also present with empty content when there is no error, so
     * `FormAjax` can swap it in place — same contract as {@see \Oikaze\Web\Html::firstError()}).
     *
     * @param array<string, mixed> $attributes
     */
    protected static function error(object $model, string $attribute, array $attributes = []): string
    {
        static::applyPreset($attributes, 'error');
        $message = static::getFirstError($model, $attribute);

        return '<p' . static::renderTagAttributes(['data-error' => $attribute] + $attributes) . '>'
            . static::encode((string) ($message ?? ''))
            . '</p>';
    }

    /**
     * Renders an error summary for one or more models as `<ul>`.
     *
     * @param object|array<int, object> $models model or model list
     * @param array<string, mixed> $attributes `header` / `footer` options
     */
    protected static function errorSummary(object|array $models, array $attributes = []): string
    {
        $list = is_array($models) ? $models : [$models];
        $errors = [];
        foreach ($list as $model) {
            if (method_exists($model, 'getFirstErrors')) {
                /**
                 * @var array<string, string> $modelErrors
                 */
                $modelErrors = $model->getFirstErrors();
                foreach ($modelErrors as $message) {
                    $errors[] = $message;
                }
            }
        }
        $html = '';
        $header = is_string($attributes['header'] ?? null) ? $attributes['header'] : null;
        $footer = is_string($attributes['footer'] ?? null) ? $attributes['footer'] : null;
        $listAttributes = $attributes;
        unset($listAttributes['header'], $listAttributes['footer']);
        $listAttributes['style'] = $errors === [] ? 'display:none' : ($listAttributes['style'] ?? null);
        if ($header !== null) {
            $html .= static::tag('p', static::encode($header));
        }
        $html .= static::ul($errors, $listAttributes);
        if ($footer !== null && $errors !== []) {
            $html .= static::tag('p', static::encode($footer));
        }

        return $html;
    }

    /**
     * Neutralises links whose scheme can execute script (same contract as
     * {@see \Oikaze\Web\Html::safeUrl()}).
     */
    protected static function safeUrl(string $url): string
    {
        foreach (['javascript', 'vbscript', 'data'] as $dangerous) {
            if (preg_match('/^\s*' . $dangerous . '\s*:/i', $url) === 1) {
                return '#';
            }
        }
        $scheme = '';
        if (preg_match('/^\s*([a-zA-Z][a-zA-Z0-9+.-]*):/', $url, $match) === 1) {
            $scheme = strtolower((string) $match[1]);
        }
        if (!in_array($scheme, ['', 'http', 'https', 'mailto', 'tel', 'ftp'], true)) {
            return '#';
        }

        return $url;
    }

    /**
     * Resolves an array route through the Web Url helper; strings pass through.
     *
     * @param string|array<int|string, mixed> $url
     */
    protected static function url(string|array $url): string
    {
        if (is_string($url)) {
            return $url;
        }
        if (class_exists(\Oikaze\Web\Url::class)) {
            return \Oikaze\Web\Url::to($url);
        }

        $route = is_string($url[0] ?? null) ? $url[0] : '';
        unset($url[0]);
        $query = http_build_query($url);

        return $route . ($query !== '' ? '?' . $query : '');
    }
}

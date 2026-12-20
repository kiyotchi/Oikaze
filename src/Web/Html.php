<?php

declare(strict_types=1);

namespace Oikaze\Web;

/**
 * HTML generation helpers. All values taken from user input must pass
 * through {@see Html::encode()}; raw output requires explicit care.
 */
final class Html
{
    public static function encode(string|\Stringable|int|float|null $value): string
    {
        return htmlspecialchars(
            $value === null ? '' : (string) $value,
            \ENT_QUOTES | \ENT_SUBSTITUTE,
            'UTF-8',
        );
    }

    /**
     * Builds an attribute string: leading space included when non-empty.
     *
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === false) {
                continue;
            }
            $html .= ' ' . strtolower($name);
            if (!is_bool($value) && $value !== null && $value !== '') {
                $html .= '="' . self::encode((string) $value) . '"';
            }
        }

        return $html;
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function tag(string $name, string $content = '', array $attributes = []): string
    {
        if ($content === '' && self::isVoidElement($name)) {
            return '<' . $name . self::attributes($attributes) . '>';
        }

        return '<' . $name . self::attributes($attributes) . '>'
            . $content
            . '</' . $name . '>';
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function beginTag(string $name, array $attributes = []): string
    {
        return '<' . $name . self::attributes($attributes) . '>';
    }

    public static function endTag(string $name): string
    {
        return '</' . $name . '>';
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function a(string $text, string $url, array $attributes = []): string
    {
        return self::tag('a', $text, ['href' => self::safeUrl($url)] + $attributes);
    }

    /**
     * Neutralises links whose scheme can execute script. Dev-authored constants
     * are unaffected; URLs sourced from user content (menus etc.) can no longer
     * carry javascript:/vbscript:/data: payloads (監査修正).
     */
    public static function safeUrl(string $url): string
    {
        $scheme = '';

        // "javascript:alert(1)" has no valid parse_url host — check the prefix first
        foreach (['javascript', 'vbscript', 'data'] as $dangerous) {
            if (preg_match('/^\s*' . $dangerous . '\s*:/i', $url) === 1) {
                return '#';
            }
        }
        if (preg_match('/^\s*([a-zA-Z][a-zA-Z0-9+.-]*):/', $url, $match) === 1) {
            $scheme = strtolower($match[1]);
        }
        if (!in_array($scheme, ['', 'http', 'https', 'mailto', 'tel', 'ftp', '#'], true)) {
            return '#';
        }

        return $url;
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function button(string $label, array $attributes = []): string
    {
        return self::tag('button', $label, $attributes);
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function input(string $type, string $name, ?string $value = null, array $attributes = []): string
    {
        return self::tag('input', '', [
            'type' => $type,
            'name' => $name,
            'value' => $value,
        ] + $attributes);
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function textarea(string $name, ?string $value = null, array $attributes = []): string
    {
        return self::tag('textarea', self::encode((string) $value), ['name' => $name] + $attributes);
    }

    /**
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function label(string $text, ?string $for = null, array $attributes = []): string
    {
        return self::tag('label', self::encode($text), ['for' => $for] + $attributes);
    }

    /**
     * @param array<int|string, string> $items value => text
     * @param list<string> $selected selected values
     * @param array<string, string|int|bool|null> $attributes
     */
    public static function select(string $name, array $items, array $selected = [], array $attributes = []): string
    {
        $options = '';
        $selectedStrings = array_map('strval', $selected);
        foreach ($items as $value => $text) {
            // explicit value="" (Html::attributes renders empty strings as bare attributes)
            $options .= '<option value="' . self::encode((string) $value) . '"'
                . (in_array((string) $value, $selectedStrings, true) ? ' selected' : '')
                . '>' . self::encode((string) $text) . '</option>';
        }

        return self::tag('select', $options, ['name' => $name] + $attributes);
    }

    /**
     * Hidden CSRF token field (name `_csrf`, matched by CsrfMiddleware).
     */
    public static function csrfField(string $token): string
    {
        // input() encodes attributes — do not double-encode the token here
        // (監査修正: 二重エスケープでカスタムトークンが全フォーム 403 化していた)
        return self::input('hidden', '_csrf', $token);
    }

    /**
     * First validation error of an attribute, rendered as a small red text.
     * The node is always rendered with `data-error="<attribute>"` so that
     * FormAjax (M16) can replace its content in place without a page reload
     * (empty content when there is no error).
     */
    public static function firstError(object $model, string $attribute): string
    {
        if (!method_exists($model, 'getFirstErrors')) {
            return '';
        }
        /** @var array<string, string> $errors */
        $errors = $model->getFirstErrors();
        $message = $errors[$attribute] ?? null;

        return '<p class="text-red-600 text-xs mt-1" data-error="' . self::encode($attribute) . '">'
            . self::encode((string) ($message ?? ''))
            . '</p>';
    }

    private static function isVoidElement(string $name): bool
    {
        return in_array(strtolower($name), [
            'br', 'hr', 'img', 'input', 'meta', 'link', 'source', 'area', 'col', 'embed', 'track', 'wbr',
        ], true);
    }
}

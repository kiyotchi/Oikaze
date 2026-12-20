<?php

declare(strict_types=1);

namespace Oikaze\Base;

if (!\function_exists(__NAMESPACE__ . '\\t')) {
    /**
     * Translates a message through the lightweight I18N catalog (M14).
     *
     * Generated code example: `\Oikaze\Base\t('app', 'name')`.
     * Without a matching catalog entry the message key itself is returned.
     *
     * @param array<string, string|int|float|bool|null> $params `{name}` placeholders
     */
    function t(string $category, string $message, array $params = [], ?string $lang = null): string
    {
        return I18N::translate($category, $message, $params, $lang);
    }
}

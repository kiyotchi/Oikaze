<?php

declare(strict_types=1);

namespace Oikaze\Base;

use Oikaze\Support\Env;

/**
 * Message catalog runtime (M14 lightweight → M15 full catalog loader).
 *
 * Provides the translation lookup used by generated code and framework
 * messages such as `\Oikaze\Base\t('app', 'name')`:
 *
 * - locale: explicit $lang → Application-set locale → `OIKAZE_LANG` env → 'ja'
 * - catalog files: `{framework}/src/Support/Messages/{lang}.php` then
 *   `{app}/messages/{lang}.php` (app entries override framework entries)
 * - format: `return ['category' => ['message key' => 'translation']];`
 * - missing catalog / missing key falls back to English, then to the key itself
 * - `{name}` placeholders are replaced from $params
 */
final class I18N
{
    /** @var array<string, array<string, array<string, string>>> lang => category => message => translation */
    private static array $catalogs = [];

    /** app-side catalog directory; null means `{cwd}/messages` */
    public static ?string $appMessagesDir = null;

    /** locale explicitly set by the application (null = read OIKAZE_LANG env) */
    private static ?string $locale = null;

    /**
     * Sets the active locale (e.g. from Application config / `.env OIKAZE_LANG`).
     * Pass null to fall back to the environment lookup.
     */
    public static function setLocale(?string $locale): void
    {
        self::$locale = $locale === '' ? null : $locale;
    }

    /**
     * Effective locale: explicit $lang → Application locale → OIKAZE_LANG env → 'ja'.
     */
    public static function locale(?string $lang = null): string
    {
        $candidate = $lang;
        if ($candidate === null || $candidate === '') {
            $candidate = self::$locale;
        }
        if ($candidate === null || $candidate === '') {
            $candidate = Env::get('OIKAZE_LANG');
        }
        if ($candidate === null || $candidate === '') {
            $candidate = 'ja';
        }

        return $candidate;
    }

    /**
     * Application name resolution:
     *   1. `.env OIKAZE_APP_NAME` (highest priority)
     *   2. `t('app', 'app.name')` catalog entry (language-specific)
     *   3. 'Oikaze'
     */
    public static function appName(): string
    {
        $envName = Env::get('OIKAZE_APP_NAME');
        if (is_string($envName) && trim($envName) !== '') {
            return trim($envName);
        }

        $name = self::translate('app', 'app.name');

        return $name !== '' && $name !== 'app.name' ? $name : 'Oikaze';
    }

    /**
     * Additional catalog directories searched between the framework defaults
     * and the app `messages/` override (M31). Later entries override earlier
     * ones; order: framework → sources[0..n] → app dir.
     *
     * @var list<string>
     */
    public static array $sources = [];

    /**
     * Plural message selection (M31): count → singular vs plural key. For ja
     * (no plural forms) the singular key is always used; {n} is formatted
     * locale-aware (grouped digits).
     *
     * @param array<string, string|int|float|bool|null> $params
     */
    public static function plural(string $category, string $singular, string $plural, int|float|string $count, array $params = []): string
    {
        $locale = self::locale();
        $isSingular = str_starts_with(strtolower($locale), 'ja')
            || ((int) $count === 1 && (string) $count === (string) (int) $count)
            || ((string) $count === '1');

        $key = $isSingular ? $singular : $plural;

        return self::translate($category, $key, ['n' => self::formatCount($count)] + $params);
    }

    /** Locale-aware (grouped) numeric formatting for message counts. */
    public static function formatCount(int|float|string $count): string
    {
        if (is_string($count) && !is_numeric($count)) {
            return $count;
        }

        $locale = self::locale();
        if (\extension_loaded('intl')) {
            $icu = strtolower(explode('_', $locale)[0]) . '_' . strtoupper(explode('_', $locale)[0]);
            $formatter = new \NumberFormatter($icu, \NumberFormatter::DEFAULT_STYLE);
            $formatted = $formatter->format((float) $count);
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return number_format((float) $count, 0, '.', ',');
    }

    /**
     * @param array<string, string|int|float|bool|null> $params
     */
    public static function translate(string $category, string $message, array $params = [], ?string $lang = null): string
    {
        $locale = self::locale($lang);

        $translated = self::lookup($locale, $category, $message);
        if ($translated === null && $locale !== 'en') {
            $translated = self::lookup('en', $category, $message);
        }

        $text = $translated ?? $message;

        if ($params === []) {
            return $text;
        }

        $replace = [];
        foreach ($params as $name => $value) {
            $replace['{' . $name . '}'] = $value === null ? '' : (string) $value;
        }

        return strtr($text, $replace);
    }

    /**
     * Catalog for one language (framework defaults merged with app overrides).
     *
     * @return array<string, array<string, string>>
     */
    public static function catalog(string $lang): array
    {
        if (isset(self::$catalogs[$lang])) {
            return self::$catalogs[$lang];
        }

        $catalog = [];
        if (preg_match('/^[A-Za-z0-9_-]+$/', $lang) === 1) {
            $frameworkFile = dirname(__DIR__) . '/Support/Messages/' . $lang . '.php';
            $appDir = self::$appMessagesDir ?? ((getcwd() ?: '.') . '/messages');
            $appFile = rtrim($appDir, '/') . '/' . $lang . '.php';

            $catalog = self::mergeCatalog($catalog, self::readCatalogFile($frameworkFile));
            foreach (self::$sources as $sourceDir) {
                $catalog = self::mergeCatalog($catalog, self::readCatalogFile(rtrim((string) $sourceDir, '/') . '/' . $lang . '.php'));
            }
            $catalog = self::mergeCatalog($catalog, self::readCatalogFile($appFile));
        }

        return self::$catalogs[$lang] = $catalog;
    }

    /** Clears cached catalogs, the locale and the app directory override (for tests). */
    public static function reset(): void
    {
        self::$catalogs = [];
        self::$appMessagesDir = null;
        self::$locale = null;
        self::$sources = [];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function readCatalogFile(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        $data = require $file;
        if (!is_array($data)) {
            return [];
        }

        $result = [];
        foreach ($data as $category => $messages) {
            if (!is_string($category) || !is_array($messages)) {
                continue;
            }
            foreach ($messages as $key => $translation) {
                if (is_string($key) && is_string($translation)) {
                    $result[$category][$key] = $translation;
                }
            }
        }

        return $result;
    }

    /**
     * @param array<string, array<string, string>> $base
     * @param array<string, array<string, string>> $override
     * @return array<string, array<string, string>>
     */
    private static function mergeCatalog(array $base, array $override): array
    {
        foreach ($override as $category => $messages) {
            $base[$category] = array_merge($base[$category] ?? [], $messages);
        }

        return $base;
    }

    private static function lookup(string $lang, string $category, string $message): ?string
    {
        return self::catalog($lang)[$category][$message] ?? null;
    }
}

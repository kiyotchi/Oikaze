<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * Locale-aware formatter (M31) roughly matching Yii2's Formatter:
 *
 *   $f = new Formatter();                  // locale = I18N::locale()
 *   $f->asDate('2026-12-20');              // 2026年12月20日 (ja) / Dec 20, 2026 (en)
 *   $f->asNumber(12345.6);
 *   $f->asCurrency(1234);
 *   $f->asPercent(0.25);
 *   $f->asBoolean(true);
 *   $f->asSize(1536);
 *
 * With ext-intl NumberFormatter / IntlDateFormatter are used; without it,
 * per-locale PHP date formats and number_format() fallbacks apply. Both
 * paths are covered in tests (useIntl toggle). Explicit PHP format strings
 * ($dateFormat etc.) always bypass intl.
 */
final class Formatter
{
    public ?string $locale = null;

    /** false forces the PHP fallback path (tests; ext-intl detection is automatic) */
    public bool $useIntl = true;

    /** explicit PHP date() format overrides; null = locale-aware defaults */
    public ?string $dateFormat = null;

    public ?string $timeFormat = null;

    public ?string $datetimeFormat = null;

    /** ISO 4217 code; null = per-locale default (ja → JPY, en → USD) */
    public ?string $currencyCode = null;

    /** @param array<string, mixed> $config property overrides */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    // ---- dates ------------------------------------------------------------------

    /**
     * @param string|int|\DateTimeInterface|null $value DateTime, unix timestamp or date string
     */
    public function asDate(string|int|\DateTimeInterface|null $value): string
    {
        return $this->formatDate($value, $this->dateFormat, 'date');
    }

    /**
     * @param string|int|\DateTimeInterface|null $value
     */
    public function asTime(string|int|\DateTimeInterface|null $value): string
    {
        return $this->formatDate($value, $this->timeFormat, 'time');
    }

    /**
     * @param string|int|\DateTimeInterface|null $value
     */
    public function asDatetime(string|int|\DateTimeInterface|null $value): string
    {
        return $this->formatDate($value, $this->datetimeFormat, 'datetime');
    }

    /** Formats a datetime as its unix timestamp (string). */
    public function asTimestamp(string|int|\DateTimeInterface|null $value): string
    {
        $date = $this->parseDateValue($value);

        return $date === null ? '' : (string) $date->getTimestamp();
    }

    private function formatDate(mixed $value, ?string $override, string $kind): string
    {
        $date = $this->parseDateValue($value);
        if ($date === null) {
            return '';
        }

        // an explicit PHP format string always wins
        if ($override !== null) {
            return $date->format($override);
        }

        if ($this->intlAvailable()) {
            $formatter = new \IntlDateFormatter(
                $this->intlLocale(),
                \IntlDateFormatter::NONE,
                \IntlDateFormatter::NONE,
                $date->getTimezone()->getName(),
                \IntlDateFormatter::GREGORIAN,
                $this->intlDatePattern($kind),
            );
            $formatted = $formatter->format($date->getTimestamp());
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return $date->format($this->fallbackDateFormat($kind));
    }

    // ---- numbers ------------------------------------------------------------------

    public function asNumber(null|bool|int|float|string $value, ?int $decimals = null): string
    {
        if ($value === null || $value === '' || is_bool($value)) {
            return '';
        }

        $number = (float) $value;

        if ($this->intlAvailable()) {
            $formatter = new \NumberFormatter($this->intlLocale(), \NumberFormatter::DEFAULT_STYLE);
            if ($decimals !== null) {
                $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
                $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
                $formatted = $formatter->format($number);
            } else {
                $formatted = $formatter->format($number);
            }

            return $formatted !== false
                ? $formatted
                : number_format($number, $decimals ?? 0, '.', ',');
        }

        $decimalCount = $decimals
            ?? (str_contains((string) $value, '.') ? strlen(substr((string) $value, strpos((string) $value, '.') + 1)) : 0);

        return number_format($number, $decimalCount, '.', ',');
    }

    public function asCurrency(float|int|string $value, ?string $currency = null): string
    {
        $currency ??= $this->defaultCurrency();
        $number = (float) $value;

        if ($this->intlAvailable()) {
            $formatter = new \NumberFormatter($this->intlLocale(), \NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($number, $currency);

            return $formatted !== false
                ? $formatted
                : number_format($number, 0, '.', ',') . ' ' . $currency;
        }

        return $this->localeBeginsWith('ja')
            ? number_format($number, 0, '.', ',') . ' 円'
            : '$' . number_format($number, 2);
    }

    /** Fraction (0.25) → localized percent string ('25%', en '25%' / de '25 %'). */
    public function asPercent(null|bool|int|float|string $value, ?int $decimals = null): string
    {
        if ($value === null || $value === '' || is_bool($value)) {
            return '';
        }
        $number = (float) $value;

        if ($this->intlAvailable()) {
            $formatter = new \NumberFormatter($this->intlLocale(), \NumberFormatter::PERCENT);
            if ($decimals !== null) {
                $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
                $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            }
            $formatted = $formatter->format($number);

            return $formatted !== false
                ? $formatted
                : number_format($number * 100, $decimals ?? 0, '.', ',') . '%';
        }

        return number_format($number * 100, $decimals ?? 0, '.', ',') . '%';
    }

    /** 'はい' / 'Yes' via the app catalog (crud.yes / crud.no), '' for empty values. */
    public function asBoolean(null|bool|int|string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $truthy = in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);

        return I18N::translate('app', $truthy ? 'crud.yes' : 'crud.no');
    }

    /** Bytes → localized readable size (KiB-based units, 1000-based with decimal). */
    public function asSize(int|float|string|null $value, int $decimals = 1, bool $decimal = false): string
    {
        if ($value === null) {
            return '';
        }
        $bytes = (float) $value;
        if ($bytes < 0) {
            return '';
        }

        $base = $decimal ? 1000.0 : 1024.0;
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $index = 0;
        while ((int) $bytes >= (int) $base && $index < count($units) - 1) {
            $bytes /= $base;
            $index++;
        }

        return $this->asNumber($bytes, $index === 0 ? 0 : $decimals) . ' ' . $units[$index];
    }

    // ---- internals ----------------------------------------------------------------

    /**
     * @return \DateTimeImmutable|null parsed value; null for null/''/unparseable input
     */
    public function parseDateValue(mixed $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeImmutable) {
            return $value;
        }
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }
        if (is_int($value)) {
            return $this->timestampToDate($value);
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        if (ctype_digit($trimmed)) {
            return $this->timestampToDate((int) $trimmed);
        }

        $formats = ['Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s.uP', 'Y-m-d H:i:s', 'Y-m-d', 'Y-m'];
        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $trimmed);
            if ($date !== false) {
                return $date;
            }
        }

        return null;
    }

    private function timestampToDate(int $timestamp): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    private function intlAvailable(): bool
    {
        return $this->useIntl && \extension_loaded('intl');
    }

    /** I18N locale ('ja'/'en'/'de'...) mapped to an ICU locale id (ja_JP/en_US/...). */
    public function intlLocale(): string
    {
        $base = strtolower(explode('_', $this->effectiveLocale())[0]);

        return $base . '_' . strtoupper($base);
    }

    private function localeBeginsWith(string $prefix): bool
    {
        return str_starts_with(strtolower($this->effectiveLocale()), strtolower($prefix));
    }

    private function effectiveLocale(): string
    {
        return $this->locale ?? I18N::locale();
    }

    private function defaultCurrency(): string
    {
        if ($this->currencyCode !== null) {
            return $this->currencyCode;
        }

        return $this->localeBeginsWith('ja') ? 'JPY' : 'USD';
    }

    private function intlDatePattern(string $kind): string
    {
        if ($this->localeBeginsWith('ja')) {
            return match ($kind) {
                'date' => 'yyyy年M月d日',
                'time' => 'H:mm:ss',
                default => 'yyyy年M月d日 H:mm:ss',
            };
        }

        return match ($kind) {
            'date' => 'MMM d, y',
            'time' => 'h:mm a',
            default => 'MMM d, y, h:mm a',
        };
    }

    private function fallbackDateFormat(string $kind): string
    {
        if ($this->localeBeginsWith('ja')) {
            return match ($kind) {
                'date' => 'Y年n月j日',
                'time' => 'G:i:s',
                default => 'Y年n月j日 G:i:s',
            };
        }

        return match ($kind) {
            'date' => 'M j, Y',
            'time' => 'g:i A',
            default => 'M j, Y, g:i A',
        };
    }
}

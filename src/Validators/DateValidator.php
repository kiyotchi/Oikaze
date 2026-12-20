<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/**
 * Format-based date/time validator (M26). The factory keys 'date', 'datetime'
 * and 'time' map to the specialised subclasses (default 'type' differs).
 *
 *   ['from', 'date', 'format' => 'Y/m/d', 'min' => '2020-01-01'],
 */
class DateValidator extends Validator
{
    /** @var 'date'|'datetime'|'time' */
    public string $type = 'date';

    /** PHP date format; empty = the per-type default ('Y-m-d' / 'Y-m-d H:i:s' / 'H:i') */
    public string $format = '';

    public ?string $min = null;

    public ?string $max = null;

    public string $message = '';

    public string $tooSmall = '';

    public string $tooBig = '';

    protected function defaultMessages(): array
    {
        return [
            'message' => 'date.format',
            'tooSmall' => 'date.tooSmall',
            'tooBig' => 'date.tooBig',
        ];
    }

    /** @return array<string, string> */
    protected function messagePlaceholders(): array
    {
        return [
            '{format}' => $this->effectiveFormat(),
            '{type}' => $this->type,
            '{min}' => (string) $this->min,
            '{max}' => (string) $this->max,
        ];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $date = $this->parse($value);

        if ($date === null) {
            return $this->message;
        }

        if ($this->min !== null) {
            $min = $this->parse($this->min);
            if ($min !== null && $date < $min) {
                return $this->tooSmall;
            }
        }
        if ($this->max !== null) {
            $max = $this->parse($this->max);
            if ($max !== null && $date > $max) {
                return $this->tooBig;
            }
        }

        return null;
    }

    private function effectiveFormat(): string
    {
        return $this->format !== ''
            ? $this->format
            : match ($this->type) {
                'datetime' => 'Y-m-d H:i:s',
                'time' => 'H:i',
                default => 'Y-m-d',
            };
    }

    private function parse(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) && !$value instanceof \Stringable) {
            return null;
        }

        $format = $this->effectiveFormat();
        $date = \DateTimeImmutable::createFromFormat('!' . $format, (string) $value);
        if ($date === false) {
            return null;
        }

        // reject trailing garbage (e.g. "2024-01-01 10:00" for 'Y-m-d')
        $errors = \DateTimeImmutable::getLastErrors();
        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }
        if ($date->format($format) !== (string) $value) {
            return null;
        }

        return $date;
    }
}

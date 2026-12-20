<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class IntegerValidator extends Validator
{
    public ?int $min = null;
    public ?int $max = null;
    public string $message = '';
    public string $tooSmall = '';
    public string $tooBig = '';

    protected function defaultMessages(): array
    {
        return [
            'message' => 'integer.type',
            'tooSmall' => 'integer.tooSmall',
            'tooBig' => 'integer.tooBig',
        ];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/', $value) === 1 && (string) (int) $value === trim($value))) {
            return $this->message;
        }

        if ($this->min !== null && (int) $value < $this->min) {
            return strtr($this->tooSmall, ['{min}' => (string) $this->min]);
        }
        if ($this->max !== null && (int) $value > $this->max) {
            return strtr($this->tooBig, ['{max}' => (string) $this->max]);
        }

        return null;
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        $attributes = [];
        if ($this->min !== null) {
            $attributes['min'] = $this->min;
        }
        if ($this->max !== null) {
            $attributes['max'] = $this->max;
        }

        return $attributes;
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class StringValidator extends Validator
{
    public ?int $min = null;
    public ?int $max = null;
    public ?int $length = null;
    public string $message = '';
    public string $tooShort = '';
    public string $tooLong = '';
    public string $notEqual = '';

    protected function defaultMessages(): array
    {
        return [
            'message' => 'string.type',
            'tooShort' => 'string.tooShort',
            'tooLong' => 'string.tooLong',
            'notEqual' => 'string.notEqual',
        ];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (!is_string($value)) {
            return $this->message;
        }

        $len = mb_strlen($value);
        if ($this->length !== null && $len !== $this->length) {
            return strtr($this->notEqual, ['{length}' => (string) $this->length]);
        }
        if ($this->min !== null && $len < $this->min) {
            return strtr($this->tooShort, ['{min}' => (string) $this->min]);
        }
        if ($this->max !== null && $len > $this->max) {
            return strtr($this->tooLong, ['{max}' => (string) $this->max]);
        }

        return null;
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        $attributes = [];
        if ($this->length !== null) {
            $attributes['minlength'] = $this->length;
            $attributes['maxlength'] = $this->length;
        } else {
            if ($this->min !== null) {
                $attributes['minlength'] = $this->min;
            }
            if ($this->max !== null) {
                $attributes['maxlength'] = $this->max;
            }
        }

        return $attributes;
    }
}

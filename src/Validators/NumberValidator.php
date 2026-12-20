<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class NumberValidator extends Validator
{
    public ?float $min = null;
    public ?float $max = null;
    public string $numberPattern = '/^\s*[-+]?[0-9]*\.?[0-9]+([eE][-+]?[0-9]+)?\s*$/';
    public string $message = '';
    public string $tooSmall = '';
    public string $tooBig = '';

    protected function defaultMessages(): array
    {
        return [
            'message' => 'number.type',
            'tooSmall' => 'number.tooSmall',
            'tooBig' => 'number.tooBig',
        ];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (!is_numeric($value) && !is_string($value)) {
            return $this->message;
        }
        if (is_string($value) && preg_match($this->numberPattern, $value) !== 1) {
            return $this->message;
        }

        $number = (float) $value;
        if ($this->min !== null && $number < $this->min) {
            return strtr($this->tooSmall, ['{min}' => (string) $this->min]);
        }
        if ($this->max !== null && $number > $this->max) {
            return strtr($this->tooBig, ['{max}' => (string) $this->max]);
        }

        return null;
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        $attributes = ['step' => 'any'];
        if ($this->min !== null) {
            $attributes['min'] = $this->min;
        }
        if ($this->max !== null) {
            $attributes['max'] = $this->max;
        }

        return $attributes;
    }
}

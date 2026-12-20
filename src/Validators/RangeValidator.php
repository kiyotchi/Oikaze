<?php

declare(strict_types=1);

namespace Oikaze\Validators;

class RangeValidator extends Validator
{
    /** @var list<mixed> allowed values */
    public array $range = [];
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'range'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        return in_array($value, $this->range, true) ? null : $this->message;
    }
}

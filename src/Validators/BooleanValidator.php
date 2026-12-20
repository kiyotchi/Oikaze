<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class BooleanValidator extends Validator
{
    /** @var list<mixed> values that represent true/false states */
    public array $true = [true, 1, '1', 'true', 'on', 'yes'];
    /** @var list<mixed> */
    public array $false = [false, 0, '0', 'false', 'off', 'no'];
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'boolean'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        return in_array($value, $this->true, true) || in_array($value, $this->false, true)
            ? null
            : $this->message;
    }
}

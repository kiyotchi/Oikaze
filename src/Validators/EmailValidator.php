<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class EmailValidator extends Validator
{
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'email'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $email = filter_var((string) $value, FILTER_VALIDATE_EMAIL);

        return $email === false ? $this->message : null;
    }
}

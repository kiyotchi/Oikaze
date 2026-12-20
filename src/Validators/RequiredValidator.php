<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class RequiredValidator extends Validator
{
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'required'];
    }

    /** required fields are never skipped, even when empty */
    public bool $skipEmpty = false;

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        return self::isValueEmpty($value) ? $this->message : null;
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        return ['required' => true];
    }
}

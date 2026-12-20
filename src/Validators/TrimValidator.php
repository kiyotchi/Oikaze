<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class TrimValidator extends Validator
{
    public string $characterList = " \t\n\r\0\x0B";

    /** trim runs even on empty strings */
    public bool $skipEmpty = false;

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (is_string($value) && method_exists($model, 'setAttribute')) {
            $model->setAttribute($attribute, trim($value, $this->characterList));
        }

        return null;
    }
}

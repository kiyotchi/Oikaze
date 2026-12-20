<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/** Values marked safe only; never fails. */
final class SafeValidator extends Validator
{
    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        return null;
    }
}

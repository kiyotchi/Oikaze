<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class DefaultValueValidator extends Validator
{
    public mixed $value = null;

    public bool $skipEmpty = false;

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (self::isValueEmpty($value) && method_exists($model, 'setAttribute')) {
            $model->setAttribute(
                $attribute,
                is_callable($this->value) ? ($this->value)($model, $attribute) : $this->value,
            );
        }

        return null;
    }
}

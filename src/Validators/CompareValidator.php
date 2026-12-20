<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class CompareValidator extends Validator
{
    public ?string $compareAttribute = null;
    public mixed $value = null;
    public string $operator = '=';
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'compare'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $other = $this->compareAttribute !== null
            ? $model->getAttributeValue($this->compareAttribute)
            : $this->value;

        $ok = match ($this->operator) {
            '=', '==' => $value == $other,
            '===' => $value === $other,
            '<' => (float) $value < (float) $other,
            '<=' => (float) $value <= (float) $other,
            '>' => (float) $value > (float) $other,
            '>=' => (float) $value >= (float) $other,
            '<>', '!=' => $value != $other,
            default => throw new \Oikaze\Base\InvalidConfigException("Unknown compare operator \"$this->operator\"."),
        };

        return $ok ? null : $this->message;
    }

    /** @inheritDoc */
    protected function messagePlaceholders(): array
    {
        return ['{compareValue}' => (string) $this->value, '{compareAttribute}' => (string) $this->compareAttribute];
    }
}

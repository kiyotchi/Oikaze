<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Di\InvalidConfigException;

/**
 * Validates each element of an array attribute with a sub-rule:
 *
 * ```php
 * ['tags', 'each', 'rule' => ['string', 'max' => 20]],
 * ```
 */
final class EachValidator extends Validator
{
    protected bool $acceptsArrays = true;

    /** @var array<int, mixed>|null Yii2-style sub-rule definition */
    public ?array $rule = null;

    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'each'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (!is_array($value)) {
            return $this->message;
        }
        if ($this->rule === null || \count($this->rule) < 2) {
            throw new InvalidConfigException("The 'each' validator requires a 'rule' option.");
        }

        $host = $this->host instanceof ValidatesModel ? $this->host : $model;

        $sub = ValidatorFactory::create($host, [$attribute, ...$this->rule]);
        $subValidatorAttributes = [$attribute];

        $shim = new class ($host) implements ValidatesModel {
            /** @var list<string> */
            public array $errors = [];

            public mixed $current = null;

            public function __construct(
                public readonly ValidatesModel $host,
            ) {
            }

            public function getAttributeValue(string $attribute): mixed
            {
                return $this->current;
            }

            public function getAttributeLabel(string $attribute): string
            {
                return $this->host->getAttributeLabel($attribute);
            }

            public function addError(string $attribute, string $message): void
            {
                $this->errors[] = $message;
            }

            /** @return array<string, list<string>> */
            public function getErrors(): array
            {
                return ['' => $this->errors];
            }

            public function validate(?array $attributeNames = null): bool
            {
                return $this->errors === [];
            }

            public function load(array $data, ?string $formName = null): bool
            {
                return false;
            }
        };

        // restrict the sub validator to the attribute being validated
        $sub = $sub->onlyAttributes($subValidatorAttributes) ?? $sub;

        $messages = [];
        foreach ($value as $key => $element) {
            $shim->current = $element;
            $shim->errors = [];
            $sub->validate($shim);
            if ($shim->errors !== []) {
                foreach ($shim->errors as $message) {
                    $messages[] = "$key: $message";
                }
            }
        }

        if ($messages !== []) {
            $model->addError($attribute, implode('; ', $messages));
        }

        return null;
    }
}

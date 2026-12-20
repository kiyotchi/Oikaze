<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * Shared validation behaviour for ActiveRecord and FormModel:
 * rules parsing, scenario handling and error collection.
 * The class using this trait must provide rules() and attribute labels.
 */
trait ValidatableTrait
{
    public string $scenario = 'default';

    /** @var array<string, list<string>> attribute => messages */
    private array $__errors = [];

    /**
     * @return list<array<int|string, mixed>> Yii2-style rule definitions
     */
    abstract public function rules(): array;

    /**
     * @return array<string, string> attribute => label
     */
    public function attributeLabels(): array
    {
        return [];
    }

    public function getAttributeLabel(string $attribute): string
    {
        return $this->attributeLabels()[$attribute] ?? $attribute;
    }

    public function getAttributeValue(string $attribute): mixed
    {
        return $this->getAttribute($attribute);
    }

    /**
     * Returns the value of an attribute; the host class defines raw access
     * ({@see getAttribute()}).
     */
    protected abstract function getAttribute(string $attribute): mixed;

    /**
     * @param list<string>|null $attributeNames
     */
    public function validate(?array $attributeNames = null): bool
    {
        $this->clearErrors();

        foreach ($this->buildValidators() as $validator) {
            if (!$validator->appliesTo($this->scenario)) {
                continue;
            }
            if ($attributeNames !== null) {
                $validator = $validator->onlyAttributes($attributeNames);
                if ($validator === null || $validator->isEmpty()) {
                    continue;
                }
            }
            $validator->validate($this);
        }

        return !$this->hasErrors();
    }

    /**
     * Instantiates the validators for the current rule configuration.
     *
     * @return list<\Oikaze\Validators\Validator>
     */
    public function buildValidators(): array
    {
        $validators = [];

        foreach ($this->rules() as $rule) {
            $validators[] = \Oikaze\Validators\ValidatorFactory::create($this, $rule);
        }

        return $validators;
    }

    /**
     * Attribute names that are safe for mass assignment (appear in any rule
     * other than an 'unsafe' one).
     *
     * @param string|null $scenario
     * @return list<string>
     */
    public function safeAttributes(?string $scenario = null): array
    {
        if ($scenario === null) {
            $scenario = $this->scenario;
        }

        $safe = [];
        foreach ($this->buildValidators() as $validator) {
            if (!$validator->appliesTo($scenario)) {
                continue;
            }
            if ($validator->name === 'unsafe') {
                $safe = array_diff($safe, $validator->attributes);
                continue;
            }
            foreach ($validator->attributes as $attribute) {
                if ($attribute !== '*' && !in_array($attribute, $safe, true)) {
                    $safe[] = $attribute;
                }
            }
        }

        return array_values($safe);
    }

    /**
     * HTML5 client-side validation attributes for an attribute (M26):
     * merged from the rules of the current scenario, e.g.
     * `['required' => true, 'maxlength' => 100]`. ActiveForm inputs use this
     * automatically; attributes with a `when` condition are excluded.
     *
     * @return array<string, mixed>
     */
    public function clientAttributes(string $attribute): array
    {
        $merged = [];
        foreach ($this->buildValidators() as $validator) {
            if (!$validator->appliesTo($this->scenario)
                || !in_array($attribute, $validator->attributes, true)
                || $validator->name === 'unsafe'
                || $validator->when !== null) {
                continue;
            }
            foreach ($validator->clientAttributes() as $name => $value) {
                if ($value === null) {
                    continue;
                }
                $merged[$name] = $value;
            }
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function setAttributes(array $values): void
    {
        $safe = $this->safeAttributes();
        foreach ($values as $name => $value) {
            if (in_array((string) $name, $safe, true)) {
                $this->setAttribute((string) $name, $value);
            }
        }
    }

    protected abstract function setAttribute(string $attribute, mixed $value): void;

    // ---- error collection ---------------------------------------------------

    public function hasErrors(): bool
    {
        return $this->__errors !== [];
    }

    public function addError(string $attribute, string $message): void
    {
        $this->__errors[$attribute][] = $message;
    }

    /**
     * @return array<string, list<string>> attribute => messages
     */
    public function getErrors(): array
    {
        return $this->__errors;
    }

    /**
     * @return array<string, string> attribute => first message
     */
    public function getFirstErrors(): array
    {
        $first = [];
        foreach ($this->__errors as $attribute => $messages) {
            $first[$attribute] = $messages[0];
        }

        return $first;
    }

    /**
     * @return list<string> messages of all errors
     */
    public function getErrorMessages(bool $showAll = false): array
    {
        $messages = [];
        foreach ($this->__errors as $attribute => $list) {
            $messageList = $showAll ? $list : array_slice($list, 0, 1);
            foreach ($messageList as $message) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    /**
     * @param list<string>|null $attributeNames
     */
    public function clearErrors(?array $attributeNames = null): void
    {
        $this->__errors = $attributeNames === null ? [] : array_diff_key(
            $this->__errors,
            array_flip($attributeNames),
        );
    }
}

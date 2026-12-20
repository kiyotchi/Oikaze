<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/**
 * What a model must expose for validators: attribute access and error collection.
 * Both FormModel and ActiveRecord satisfy this through ValidatableTrait.
 */
interface ValidatesModel
{
    public function getAttributeValue(string $attribute): mixed;

    public function getAttributeLabel(string $attribute): string;

    public function addError(string $attribute, string $message): void;

    /**
     * @return array<string, list<string>> attribute => error messages
     */
    public function getErrors(): array;

    /**
     * @param list<string>|null $attributeNames
     */
    public function validate(?array $attributeNames = null): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function load(array $data, ?string $formName = null): bool;
}

<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/**
 * Validator implemented by a callable or a model method `validateXxx()`.
 *
 * Signature: function (object $model, string $attribute, array $params): void
 * The callable is expected to call $model->addError(...) when invalid.
 */
final class InlineValidator extends Validator
{
    /** @var callable(ValidatesModel, string, array<string, mixed>): void */
    private $callback;

    /**
     * @param callable(ValidatesModel, string, array<string, mixed>): void $callback
     * @param list<string> $attributes
     * @param list<string>|null $on
     */
    public function __construct(
        string $name,
        array $attributes,
        callable $callback,
        ?array $on = null,
    ) {
        $this->callback = $callback;

        parent::__construct($name, $attributes, [], $on);
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $params = ['attribute' => $attribute];
        ($this->callback)($model, $attribute, $params);

        return null;
    }
}

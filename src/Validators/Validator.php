<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Base\ValidatableTrait;

/**
 * Base class for validators. One instance per rules() entry; may validate
 * several attributes.
 */
abstract class Validator
{
    public bool $skipEmpty = true;

    /** @var (callable(ValidatesModel, string): bool)|null Yii2-style conditional rule; false skips the attribute (M26) */
    public $when = null;

    private const EMPTY_VALUES = ['', null, []];

    public function __construct(
        public readonly string $name,
        /** @var list<string> */
        public readonly array $attributes = [],
        /** @var array<string, mixed> */
        protected array $options = [],
        /** @var list<string>|null scenario names; null = all */
        public readonly ?array $on = null,
        /** @var object|null the model that declared this validator */
        public readonly ?object $host = null,
    ) {
        // Apply rule options to writable properties (e.g. max/min/message/skipEmpty)
        foreach ($options as $option => $value) {
            if (!is_string($option) || !property_exists($this, $option)) {
                continue;
            }
            $property = new \ReflectionProperty($this, $option);
            if ($property->isReadOnly() || $property->isStatic()) {
                continue;
            }
            $property->setValue($this, $value);
        }

        // Localized default messages (custom messages from options are kept as-is)
        foreach ($this->defaultMessages() as $property => $key) {
            $prop = new \ReflectionProperty($this, $property);
            if ($prop->getValue($this) === '') {
                $prop->setValue($this, \Oikaze\Base\I18N::translate('validator', $key));
            }
        }
    }

    /**
     * Default message properties: property name => catalog key under 'validator'.
     *
     * @return array<string, string>
     */
    protected function defaultMessages(): array
    {
        return [];
    }

    public function appliesTo(string $scenario): bool
    {
        return $this->on !== null ? in_array($scenario, $this->on, true) : true;
    }

    public function isEmpty(): bool
    {
        return $this->attributes === [];
    }

    /** @var list<string>|null attribute subset set by onlyAttributes() */
    private ?array $restrictedAttributes = null;

    /**
     * Restrict to a subset of attributes (used when validating specific names).
     * Returns null when none of this validator's attributes are requested.
     *
     * @param list<string> $attributeNames
     */
    public function onlyAttributes(array $attributeNames): ?static
    {
        $filtered = array_values(array_intersect($this->attributes, $attributeNames));
        if ($filtered === []) {
            return null;
        }
        if (\count($filtered) === \count($this->attributes)) {
            return $this;
        }

        $clone = clone $this;
        $clone->restrictedAttributes = $filtered;

        return $clone;
    }

    /**
     * @return list<string>
     */
    public function attributes(): array
    {
        return $this->restrictedAttributes ?? $this->attributes;
    }

    public function validate(ValidatesModel $model): void
    {
        foreach ($this->restrictedAttributes ?? $this->attributes as $attribute) {
            $value = $model->getAttributeValue($attribute);

            if ($this->when !== null && !(($this->when)($model, $attribute))) {
                continue;
            }

            // 監査修正: ユーザー入力は配列になりうる(email[0]=x 等)。配列を
            // (string) キャストするバリデータ配列で warning→ErrorException(500)
            // になるのを一律で invalid に落とす(配列値を本来受け付ける Each 等は例外)
            if (is_array($value) && !$this->acceptsArrays) {
                $model->addError($attribute, self::formatMessage('{attribute} is invalid.', [
                    '{attribute}' => $model->getAttributeLabel($attribute),
                ]));

                continue;
            }

            if ($this->skipEmpty && self::isValueEmpty($value)) {
                continue;
            }

            $message = $this->validateAttribute($model, $attribute, $value);

            if ($message !== null) {
                $model->addError(
                    $attribute,
                    self::formatMessage($message, [
                        '{attribute}' => $model->getAttributeLabel($attribute),
                        '{value}' => self::stringify($value),
                    ] + $this->messagePlaceholders()),
                );
            }

            $this->afterValidate($model, $attribute, $value);
        }
    }

    /**
     * Extra message placeholders, e.g. {min}, {max}.
     *
     * @return array<string, string>
     */
    protected function messagePlaceholders(): array
    {
        return [];
    }

    /**
     * HTML5 client-side validation attributes for this rule (M26), e.g.
     * `['required' => true]`, `['maxlength' => 10]`, `['pattern' => '...']`.
     * Consumed by {@see \Oikaze\Base\ValidatableTrait::clientAttributes()} and
     * merged into ActiveForm inputs.
     *
     * @return array<string, mixed>
     */
    public function clientAttributes(): array
    {
        return [];
    }

    protected function afterValidate(ValidatesModel $model, string $attribute, mixed $value): void
    {
    }

    /**
     * @return string|null null when the value is valid
     */
    /** Validators that operate on array values (e.g. EachValidator) set this to true. */
    protected bool $acceptsArrays = false;

    abstract protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string;

    protected static function isValueEmpty(mixed $value): bool
    {
        if (in_array($value, self::EMPTY_VALUES, true)) {
            return true;
        }
        if ($value instanceof \Stringable && (string) $value === '') {
            return true;
        }

        return false;
    }

    protected static function stringify(mixed $value): string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }
        if (is_array($value)) {
            return '[array]';
        }
        if (is_object($value)) {
            return method_exists($value, '__toString') ? (string) $value : $value::class;
        }

        return (string) $value;
    }

    /**
     * @param array<string, string> $placeholders
     */
    protected static function formatMessage(string $message, array $placeholders): string
    {
        return strtr($message, $placeholders);
    }
}

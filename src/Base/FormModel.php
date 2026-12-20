<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * Form model: attributes live in declared (typed) properties, values are
 * mass-assigned from POST-like arrays, and rules() validate them.
 */
abstract class FormModel extends Component implements \Oikaze\Validators\ValidatesModel
{
    use ValidatableTrait;

    /**
     * Mass assignment. When $formName is null the whole array is used;
     * otherwise `$data[$formName]` is read (Yii2 HTML form convention).
     *
     * @param array<string, mixed> $data
     */
    public function load(array $data, ?string $formName = null): bool
    {
        $values = $formName === null ? $data : ($data[$formName] ?? []);

        $this->setAttributes($values);

        return $values !== [];
    }

    /**
     * @return array<string, mixed> all attribute values (declared properties)
     */
    public function getAttributes(): array
    {
        $attributes = [];
        $reflection = new \ReflectionClass($this);
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || str_starts_with($property->getName(), '__')) {
                continue;
            }
            $name = $property->getName();
            if ($property->isInitialized($this)) {
                $attributes[$name] = $property->getValue($this);
            }
        }

        return $attributes;
    }

    protected function getAttribute(string $attribute): mixed
    {
        $props = $this->getAttributes();

        return $props[$attribute] ?? null;
    }

    /**
     * Public so that mutating validators (filter / trim / default) can modify
     * attribute values of any ValidatableTrait host.
     */
    public function setAttribute(string $attribute, mixed $value): void
    {
        $prop = new \ReflectionProperty($this, $attribute);
        assert($prop->isPublic());
        $type = $prop->getType();

        if ($value === null) {
            $prop->setValue($this, null);
        } elseif ($type === null) {
            $prop->setValue($this, $value);
        } elseif ($type instanceof \ReflectionNamedType) {
            $prop->setValue($this, match ($type->getName()) {
                'int' => (int) $value,
                'float' => (float) $value,
                'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                default => $value,
            });
        } else {
            $prop->setValue($this, $value);
        }
    }
}

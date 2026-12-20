<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ServerRequestInterface;
/**
 * Model → array serializer with REST-friendly controls (M29):
 *
 *   $serializer = Serializer::forRequest($request, Resource::class);
 *   $data = $serializer->many($models);   // fields/exclude/expand from query
 *
 * Query parameters (comma separated lists):
 *   ?fields=name,email            whitelist output fields
 *   ?exclude=auth_key             remove fields
 *   ?expand=user,comments         expand relations (lazy-loaded when needed)
 *   ?extra-fields=postCount       include getXxx() values
 */
final class Serializer
{
    /** @var list<string>|null output whitelist; null = all */
    private ?array $fields = null;

    /** @var list<string> */
    private array $excludeFields = [];

    /** @var list<string> */
    private array $expand = [];

    /** @var list<string> */
    private array $extraFields = [];

    /** class-string with a static toArray(object): array used as base conversion */
    private ?string $baseResource = null;

    /**
     * @param list<string>|null $fields
     * @param list<string> $excludeFields
     * @param list<string> $expand
     * @param list<string> $extraFields
     */
    public function __construct(
        ?array $fields = null,
        array $excludeFields = [],
        array $expand = [],
        array $extraFields = [],
        ?string $baseResource = null,
    ) {
        $this->fields = $fields;
        $this->excludeFields = $excludeFields;
        $this->expand = array_values($expand);
        $this->extraFields = array_values($extraFields);
        $this->baseResource = $baseResource;
    }

    /**
     * Builds a serializer from request query parameters; when $baseResource is
     * given, that class's static toArray() performs the base conversion
     * (generated REST resources keep their whitelist).
     */
    public static function forRequest(ServerRequestInterface $request, ?string $baseResource = null): self
    {
        $params = $request->getQueryParams();

        return new self(
            self::split($params['fields'] ?? null),
            self::split($params['exclude'] ?? $params['exclude-fields'] ?? null) ?? [],
            self::split($params['expand'] ?? null) ?? [],
            self::split($params['extra-fields'] ?? $params['extraFields'] ?? null) ?? [],
            $baseResource,
        );
    }

    public function withBaseResource(?string $class): static
    {
        $clone = clone $this;
        $clone->baseResource = $class;

        return $clone;
    }

    /**
     * @param object $model ActiveRecord / FormModel / anything with toArray()
     * @return array<string, mixed>
     */
    public function serialize(object $model): array
    {
        $data = $this->filter($this->baseToArray($model));

        // expand / extra fields live outside the fields whitelist (like Yii2)
        foreach ($this->expand as $relation) {
            if (in_array($relation, $this->excludeFields, true)) {
                continue;
            }
            $data[$relation] = $this->expanded($model, $relation);
        }
        foreach ($this->extraFields as $field) {
            if (in_array($field, $this->excludeFields, true)) {
                continue;
            }
            $method = 'get' . ucfirst($field);
            if (method_exists($model, $method)) {
                $data[$field] = $model->{$method}();
            } elseif (method_exists($model, $field)) {
                $data[$field] = $model->{$field}();
            }
        }

        return $data;
    }

    /**
     * @param list<object> $models
     * @return list<array<string, mixed>>
     */
    public function many(array $models): array
    {
        return array_map($this->serialize(...), $models);
    }

    /**
     * Applies fields / exclude rules to prepared arrays (no expand support).
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function manyArrays(array $rows): array
    {
        return array_map($this->filter(...), $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function filter(array $data): array
    {
        if ($this->excludeFields !== []) {
            $data = array_diff_key($data, array_flip($this->excludeFields));
        }
        if ($this->fields !== null) {
            $data = array_intersect_key($data, array_flip($this->fields));
        }

        return $data;
    }

    /**
     * @return mixed relation value serialized (single model, list, or scalar)
     */
    private function expanded(object $model, string $relation): mixed
    {
        $value = null;

        $value = null;
        if (method_exists($model, 'isRelationPopulated')
            && method_exists($model, 'getRelated')
            && $model->isRelationPopulated($relation)
        ) {
            $value = $model->getRelated($relation);
        } else {
            // magic/property access (AR __get lazy-loads and caches relations)
            $value = \property_exists($model, $relation) || method_exists($model, '__get')
                ? $model->{$relation}
                : null;
            if ($value === null && method_exists($model, 'get' . ucfirst($relation))) {
                $maybe = $model->{'get' . ucfirst($relation)}();
                // AR relation getters return an ActiveQuery — that is not the value itself
                if (!$maybe instanceof \Oikaze\Db\ActiveQuery) {
                    $value = $maybe;
                }
            }
        }

        if (is_array($value)) {
            $expanded = [];
            foreach ($value as $item) {
                $expanded[] = is_object($item) ? $this->baseToArray($item) : $item;
            }

            return $expanded;
        }
        if (is_object($value)) {
            return $this->baseToArray($value);
        }

        return $value;
    }

    /**
     * Base conversion: $baseResource::toArray() when configured, otherwise
     * the model's own toArray().
     *
     * @return mixed
     */
    private function baseToArray(object $model): mixed
    {
        if ($this->baseResource !== null && method_exists($this->baseResource, 'toArray')) {
            return ($this->baseResource)::toArray($model);
        }
        if (method_exists($model, 'toArray')) {
            return $model->toArray();
        }

        throw new \Oikaze\Base\InvalidConfigException(
            'The serializer requires an toArray() method on the model or a base resource class.',
        );
    }

    /** @return list<string>|null */
    private static function split(mixed $value): ?array
    {
        if (is_array($value)) {
            return array_values(array_map('strval', $value));
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        return array_values(array_filter(
            array_map(static fn (string $part): string => trim($part), explode(',', $value)),
            static fn (string $part): bool => $part !== '',
        ));
    }
}

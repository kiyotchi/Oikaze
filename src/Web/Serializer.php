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
 *   ?expand=user,comments         expand relations (declared getters / populated
 *                                 relations only — never arbitrary attributes)
 *   ?extra-fields=postCount       include getXxx() values, but only for names the
 *                                 model declares in extraFields()
 * Security: request-controlled names can never invoke arbitrary model methods
 * (e.g. ActiveRecord::delete()) nor read attributes outside the resource
 * whitelist.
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

        // expand / extra fields live outside the fields whitelist (like Yii2),
        // but never reach arbitrary model methods: extra fields must be declared
        // by the model's extraFields() and may only resolve via getXxx() getters,
        // expand may only resolve populated relations or declared relation getters.
        $declaredExtra = method_exists($model, 'extraFields') ? array_values((array) $model->extraFields()) : [];
        foreach ($this->extraFields as $field) {
            if (in_array($field, $this->excludeFields, true) || !in_array($field, $declaredExtra, true)) {
                continue;
            }
            $method = 'get' . ucfirst($field);
            if (method_exists($model, $method)) {
                $data[$field] = $model->{$method}();
            }
        }
        foreach ($this->expand as $relation) {
            if (in_array($relation, $this->excludeFields, true) || !$this->canExpand($model, $relation)) {
                continue;
            }
            $data[$relation] = $this->expanded($model, $relation);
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

    /** Whether the model declares this name as an expandable (populated relation or relation getter). */
    private function canExpand(object $model, string $relation): bool
    {
        if (method_exists($model, 'isRelationPopulated')
            && method_exists($model, 'getRelated')
            && $model->isRelationPopulated($relation)
        ) {
            return true;
        }

        return method_exists($model, 'get' . ucfirst($relation));
    }

    /**
     * @return mixed relation value serialized (single model, list, or scalar)
     */
    private function expanded(object $model, string $relation): mixed
    {
        $value = null;
        if (method_exists($model, 'isRelationPopulated')
            && method_exists($model, 'getRelated')
            && $model->isRelationPopulated($relation)
        ) {
            $value = $model->getRelated($relation);
        } else {
            $getter = 'get' . ucfirst($relation);
            if (method_exists($model, $getter)) {
                $maybe = $model->{$getter}();
                // AR relation getters return an ActiveQuery — the value lives behind
                // __get's lazy load; plain getters return the value itself
                $value = $maybe instanceof \Oikaze\Db\ActiveQuery
                    ? (method_exists($model, '__get') ? $model->{$relation} : null)
                    : $maybe;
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

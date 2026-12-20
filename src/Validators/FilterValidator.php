<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/**
 * Transforms the attribute value in place (never adds an error):
 *
 *   ['name', 'filter', 'filter' => 'trim'],
 *   ['body', 'filter', 'filter' => 'striptags'],
 *   ['slug', 'filter', 'filter' => fn ($v) => mb_strtolower(str_replace(' ', '-', (string) $v))],
 *
 * Built-in filters: 'trim', 'striptags', 'lowercase', 'uppercase' (any single
 * argument PHP function name such as 'trim' is also used directly).
 */
final class FilterValidator extends Validator
{
    /** filters run even on empty values (like the 'trim' validator) */
    public bool $skipEmpty = false;

    /** @var (callable(mixed): mixed)|string|null */
    public $filter = null;

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $filter = $this->filter;

        if (is_string($filter) && !is_callable($filter)) {
            $name = $filter;
            $filter = match ($filter) {
                'trim' => static fn (mixed $v): mixed => is_string($v) ? trim($v) : $v,
                'striptags', 'strip_tags' => static fn (mixed $v): mixed => is_string($v) ? strip_tags($v) : $v,
                'lowercase', 'strtolower', 'lower' => static fn (mixed $v): mixed => is_string($v) ? mb_strtolower($v) : $v,
                'uppercase', 'strtoupper', 'upper' => static fn (mixed $v): mixed => is_string($v) ? mb_strtoupper($v) : $v,
                default => throw new \Oikaze\Base\InvalidConfigException(
                    "Unknown built-in filter \"$name\".",
                ),
            };
        }

        if (!is_callable($filter)) {
            throw new \Oikaze\Base\InvalidConfigException(
                "The 'filter' validator requires a callable or built-in filter name.",
            );
        }

        $filtered = $filter($value);

        if (method_exists($model, 'setAttribute')) {
            $model->setAttribute($attribute, $filtered);
        }

        return null;
    }
}

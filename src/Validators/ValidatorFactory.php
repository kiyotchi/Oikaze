<?php

declare(strict_types=1);

namespace Oikaze\Validators;

/**
 * Creates validators from Yii2-style rules() entries:
 *
 * ```php
 * rules(): [
 *     [['name', 'email'], 'required'],
 *     ['email', 'email'],
 *     ['age', 'integer', 'min' => 0],
 * ]
 * ```
 */
final class ValidatorFactory
{
    /** @var array<string, class-string> */
    private const BUILTIN = [
        'required' => RequiredValidator::class,
        'string' => StringValidator::class,
        'integer' => IntegerValidator::class,
        'number' => NumberValidator::class,
        'boolean' => BooleanValidator::class,
        'email' => EmailValidator::class,
        'match' => MatchValidator::class,
        'range' => RangeValidator::class,
        'default' => DefaultValueValidator::class,
        'trim' => TrimValidator::class,
        'compare' => CompareValidator::class,
        'unique' => UniqueValidator::class,
        'each' => EachValidator::class,
        'safe' => SafeValidator::class,
        'unsafe' => SafeValidator::class,
        'url' => UrlValidator::class,
        'ip' => IpValidator::class,
        'date' => DateValidator::class,
        'datetime' => DatetimeValidator::class,
        'time' => TimeValidator::class,
        'file' => FileValidator::class,
        'image' => ImageValidator::class,
        'exist' => ExistValidator::class,
        'filter' => FilterValidator::class,
        'in' => InValidator::class,
        'captcha' => CaptchaValidator::class,
    ];

    /**
     * @param ValidatesModel $model
     * @param array<int|string, mixed> $rule Yii2-style rule entry
     */
    public static function create(ValidatesModel $model, array $rule): Validator
    {
        if (\count($rule) < 2) {
            throw new \Oikaze\Base\InvalidConfigException(
                'Each rule must have at least 2 elements: [attributes, validator].',
            );
        }

        $attributes = is_string($rule[0]) ? [$rule[0]] : $rule[0];
        $name = $rule[1];
        $options = \array_slice($rule, 2, preserve_keys: true);
        \assert(is_array($attributes));
        \assert(is_string($name) || is_callable($name));

        $onValue = $options['on'] ?? null;
        /** @var list<string>|null $on */
        $on = $onValue === null || $onValue === [] ? null : (is_array($onValue) ? array_values($onValue) : [$onValue]);
        unset($options['on']);

        if (is_callable($name) && !is_string($name)) {
            return new InlineValidator('inline', $attributes, $name, $on);
        }

        if (is_string($name) && isset(self::BUILTIN[$name])) {
            $class = self::BUILTIN[$name];

            return new $class(
                name: $name,
                attributes: array_values($attributes),
                options: $options,
                on: $on,
                host: $model,
            );
        }

        if (is_string($name) && method_exists($model, $name)) {
            $methodName = $name;

            return new InlineValidator(
                $name,
                array_values($attributes),
                /** @param list<string>|null $a */
                static function (ValidatesModel $m, string $attribute, array $params) use ($model, $methodName): void {
                    /** @var callable(ValidatesModel, string, array<string, mixed>): void $cb */
                    $cb = [$model, $methodName];
                    $cb($m, $attribute, $params);
                },
                $on,
            );
        }

        if (is_string($name) && method_exists($model, 'validate' . ucfirst($name))) {
            $methodName = 'validate' . ucfirst($name);

            return new InlineValidator(
                $name,
                array_values($attributes),
                static function (ValidatesModel $m, string $attribute, array $params) use ($model, $methodName): void {
                    /** @var callable(ValidatesModel, string, array<string, mixed>): void $cb */
                    $cb = [$model, $methodName];
                    $cb($m, $attribute, $params);
                },
                $on,
            );
        }

        throw new \Oikaze\Base\InvalidConfigException("Unknown validator \"$name\".");
    }
}

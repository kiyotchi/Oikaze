<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class ExistValidator extends Validator
{
    /** @var class-string<\Oikaze\Db\ActiveRecord>|'' */
    public string $targetClass = '';

    /** @var array<int|string, string>|string model attribute => DB column (int-keyed value = same name on both sides) */
    public array|string $targetAttribute = [];

    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'exist'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $class = $this->targetClass !== '' ? $this->targetClass : (string) $model::class;
        if (!is_subclass_of($class, \Oikaze\Db\ActiveRecord::class)) {
            throw new \Oikaze\Base\InvalidConfigException(
                'The exist validator requires a "targetClass" that is an ActiveRecord.',
            );
        }

        $mapping = match (true) {
            is_string($this->targetAttribute) => [$attribute => $this->targetAttribute],
            $this->targetAttribute === [] => [$attribute => $attribute],
            default => $this->targetAttribute,
        };

        $conditions = [];
        foreach ($mapping as $modelAttribute => $dbColumn) {
            // int key = same attribute/column name on both sides (unique と同じセマンティクス)
            $sourceAttribute = is_int($modelAttribute) ? (string) $dbColumn : (string) $modelAttribute;
            $conditions[(string) $dbColumn] = $model->getAttributeValue($sourceAttribute);
        }

        return $class::find()->where($conditions)->exists() ? null : $this->message;
    }
}

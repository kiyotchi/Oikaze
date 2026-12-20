<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Db\ActiveRecord;

final class UniqueValidator extends Validator
{
    /** @var class-string<ActiveRecord>|'' */
    public string $targetClass = '';
    /** @var array<int|string, string>|string model attribute => DB column (int-keyed value = same name on both sides) */
    public array|string $targetAttribute = [];
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'unique'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $class = $this->targetClass !== '' ? $this->targetClass : (string) $model::class;
        if (!is_subclass_of($class, ActiveRecord::class)) {
            throw new \Oikaze\Base\InvalidConfigException(
                'The unique validator requires ActiveRecord target attributes.',
            );
        }

        $mapping = match (true) {
            is_string($this->targetAttribute) => [$attribute => $this->targetAttribute],
            $this->targetAttribute === [] => [$attribute => $attribute],
            default => $this->targetAttribute,
        };

        $conditions = [];
        foreach ($mapping as $modelAttribute => $dbColumn) {
            $sourceAttribute = is_int($modelAttribute) ? $attribute : (string) $modelAttribute;
            $conditions[(string) $dbColumn] = $model->getAttributeValue($sourceAttribute);
        }

        $query = $class::find()->where($conditions);

        if ($model instanceof ActiveRecord
            && !$model->isNewRecord()
            && $model->hasPrimaryKey()
            && $model->getPrimaryKey() !== null
        ) {
            $query->andWhere(['!=', (string) ($class::primaryKey()[0] ?? 'id'), $model->getPrimaryKey()]);
        }

        return $query->exists() ? $this->message : null;
    }
}

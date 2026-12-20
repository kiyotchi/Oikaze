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
            // int key = same attribute/column name on both sides (監査修正: 検証中の
            // 属性値が他の列にも流れ込む複合キー誤判定を解消)
            $sourceAttribute = is_int($modelAttribute) ? (string) $dbColumn : (string) $modelAttribute;
            $conditions[(string) $dbColumn] = $model->getAttributeValue($sourceAttribute);
        }

        $query = $class::find()->where($conditions);

        if ($model instanceof ActiveRecord
            && !$model->isNewRecord()
            && $model->hasPrimaryKey()
            && $model->getPrimaryKey() !== null
        ) {
            // self-exclusion: single PK excludes the key; composite PK excludes only
            // the record's own tuple (a row sharing one part is NOT excluded — 監査修正)
            $pk = $class::primaryKey();
            if (count($pk) === 1) {
                $query->andWhere(['!=', $pk[0], $model->getAttributeValue($pk[0])]);
            } else {
                $parts = [];
                foreach ($pk as $column) {
                    $parts[] = ['!=', $column, $model->getAttributeValue($column)];
                }
                $query->andWhere(['or', ...$parts]);
            }
        }

        return $query->exists() ? $this->message : null;
    }
}

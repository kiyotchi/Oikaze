<?php

declare(strict_types=1);

namespace Oikaze\Data;

use Oikaze\Db\ActiveQuery;
use Oikaze\Db\ActiveRecord;

/**
 * Applies SearchModel attribute values to an ActiveQuery, mapping schema
 * column types to filter conditions (the runtime half of the SearchModel).
 *
 *   文字列      → LIKE '%x%'
 *   数値/真偽   → =
 *   日時        → `{attr}_from` / `{attr}_to` range (public properties on the search model)
 *   空文字/null → skipped
 */
final class ModelSearchFilter
{
    /**
     * @param ActiveQuery $query fresh query (find())
     * @return ActiveQuery the same instance with conditions applied
     */
    public function apply(ActiveQuery $query, ActiveRecord $model): ActiveQuery
    {
        $schema = $model->tableSchema();

        foreach ($schema->columns as $column) {
            $name = $column->name;
            $value = $model->getAttributeValue($name);
            $dbType = strtolower($column->dbType);

            // date/time columns filter via `{name}_from` / `{name}_to` below
            if (str_contains($dbType, 'datetime') || str_contains($dbType, 'date') || str_contains($dbType, 'timestamp')) {
                $from = $this->rangeValue($model, $name . '_from');
                $to = $this->rangeValue($model, $name . '_to');

                if ($from !== null && $from !== '') {
                    $query->andWhere(['>=', $name, $from]);
                }
                if ($to !== null && $to !== '') {
                    $query->andWhere(['<=', $name, $to]);
                }

                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $isText = str_contains($dbType, 'text');
            if ($isText) {
                // text columns: LIKE '%value%' — the user value is LIKE-escaped so a
                // search of "%" cannot widen the filter into a full-table match
                // (監査修正: ワイルドカード注入による全表スキャン DoS 助長を防ぐ)
                $query->andWhere(['like', $name, '%' . str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\%', '\_'],
                    (string) $value,
                ) . '%']);

                continue;
            }

            if ($column->phpType === 'integer' || $column->phpType === 'float' || $column->phpType === 'boolean') {
                $query->andWhere([$name => $value]);

                continue;
            }

            // plain strings: partial match
            $query->andWhere(['like', $name, (string) $value]);
        }

        return $query;
    }

    /**
     * Range property ({attr}_from/{attr}_to) declared on the search model.
     * Also used by GridView to render the range filter inputs.
     */
    public static function rangeValue(ActiveRecord $model, string $property): mixed
    {
        if (property_exists($model, $property)) {
            return $model->$property;
        }

        return null;
    }
}

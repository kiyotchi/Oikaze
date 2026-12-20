<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Internal engine for eager loading (`ActiveQuery::with()`, M18) and
 * junction-table relations (`ActiveQuery::viaTable()`).
 *
 * Each relation is resolved by calling the Yii2-style relation getter
 * (`getXxx(): ActiveQuery`) on one of the parent models; direct relations are
 * loaded with a single `WHERE related_col IN (...)` query, via-relations with
 * one junction query + one related query.
 *
 * @phpstan-type WithPath array{path: string, query: \Closure|null}
 * @phpstan-type RelationGroup array{query: \Closure|null, nested: list<WithPath>}
 */
final class RelationLoader
{
    /**
     * Eager-loads the given relation paths onto $models (all of the same class).
     *
     * @param list<ActiveRecord> $models
     * @param list<WithPath> $paths flat relation paths (e.g. ['user'], ['user.profile'])
     */
    public static function load(array $models, array $paths, ?Connection $db = null): void
    {
        if ($models === [] || $paths === []) {
            return;
        }

        /** @var array<string, RelationGroup> $groups */
        $groups = [];
        foreach ($paths as $item) {
            $segments = explode('.', $item['path']);
            $name = array_shift($segments);
            if ($name === '') {
                continue;
            }
            if (!isset($groups[$name])) {
                $groups[$name] = ['query' => null, 'nested' => []];
            }
            if ($segments === []) {
                if ($item['query'] !== null) {
                    $groups[$name]['query'] = $item['query'];
                }
            } else {
                $groups[$name]['nested'][] = [
                    'path' => implode('.', $segments),
                    'query' => $item['query'],
                ];
            }
        }

        foreach ($groups as $name => $group) {
            $first = $models[0];
            $relationQuery = $first->getRelationQuery($name);

            if ($relationQuery === null) {
                // Legacy relation getter returning a model directly: fall back to lazy access.
                foreach ($models as $model) {
                    $model->populateRelation($name, $model->__get($name));
                }
                continue;
            }

            if ($group['query'] !== null) {
                $returned = ($group['query'])($relationQuery);
                if ($returned instanceof ActiveQuery) {
                    $relationQuery = $returned;
                }
            }

            $results = $relationQuery->viaTable !== null
                ? self::loadViaForParents($models, $relationQuery)
                : self::loadDirect($models, $relationQuery);

            $relatedModels = [];
            foreach ($models as $model) {
                $list = $results[spl_object_id($model)] ?? [];
                $value = $relationQuery->single ? ($list[0] ?? null) : $list;
                $model->populateRelation($name, $value);
                foreach ($list as $related) {
                    $relatedModels[] = $related;
                }
            }

            if ($group['nested'] !== [] && $relatedModels !== []) {
                $unique = [];
                foreach ($relatedModels as $related) {
                    $unique[spl_object_id($related)] = $related;
                }
                self::load(array_values($unique), $group['nested'], $db);
            }
        }
    }

    /**
     * Loads a direct relation (hasMany / belongsTo / hasOne) for all parents.
     *
     * @param list<ActiveRecord> $parents
     * @return array<int, list<ActiveRecord>> spl_object_id(parent) => related models
     */
    private static function loadDirect(array $parents, ActiveQuery $query): array
    {
        $link = $query->link;
        if ($link === []) {
            throw new DbException('Relation query has no link definition.');
        }
        $relatedAttributes = array_map('strval', array_keys($link));
        $parentAttributes = array_map('strval', array_values($link));

        $result = [];
        /** @var array<string, array<string, mixed>> $tupleByKey */
        $tupleByKey = [];
        /** @var array<int, string|null> $parentKeyMap */
        $parentKeyMap = [];

        foreach ($parents as $parent) {
            $id = spl_object_id($parent);
            $result[$id] = [];
            $values = [];
            $skip = false;
            foreach ($parentAttributes as $attribute) {
                $value = $parent->getAttributeValue($attribute);
                if ($value === null) {
                    $skip = true;
                    break;
                }
                $values[] = $value;
            }
            if ($skip) {
                $parentKeyMap[$id] = null;
                continue;
            }
            $key = self::tupleKey($values);
            $parentKeyMap[$id] = $key;
            $tupleByKey[$key] = array_combine($relatedAttributes, $values);
        }

        if ($tupleByKey === []) {
            return $result;
        }

        $batch = clone $query;
        $batch->limit = null;
        $batch->offset = null;
        $batch->andWhere(self::buildCondition($relatedAttributes, $tupleByKey));

        /** @var list<ActiveRecord|array<string, mixed>> $related */
        $related = $batch->all();
        /** @var array<string, list<ActiveRecord>> $grouped */
        $grouped = [];
        foreach ($related as $item) {
            if (!$item instanceof ActiveRecord) {
                continue;
            }
            $values = [];
            foreach ($relatedAttributes as $attribute) {
                $values[] = $item->getAttributeValue($attribute);
            }
            $grouped[self::tupleKey($values)][] = $item;
        }

        foreach ($parents as $parent) {
            $id = spl_object_id($parent);
            $key = $parentKeyMap[$id] ?? null;
            if ($key !== null && isset($grouped[$key])) {
                $result[$id] = $grouped[$key];
            }
        }

        return $result;
    }

    /**
     * Loads a via-table relation for all parents.
     *
     * `$query->viaLink` maps junction column => parent attribute;
     * `$query->link` maps related attribute => junction column.
     *
     * @param list<ActiveRecord> $parents
     * @return array<int, list<ActiveRecord>> spl_object_id(parent) => related models
     */
    public static function loadViaForParents(array $parents, ActiveQuery $query): array
    {
        $viaTable = $query->viaTable;
        if ($viaTable === null || $viaTable === '') {
            throw new DbException('viaTable() was not configured for this relation.');
        }
        $link = $query->link;
        $viaLink = $query->viaLink;
        if ($link === [] || $viaLink === []) {
            throw new DbException('viaTable() requires both link and via link definitions.');
        }

        $junctionColumns = array_map('strval', array_keys($viaLink));
        $parentAttributes = array_map('strval', array_values($viaLink));
        $relatedColumns = array_map('strval', array_keys($link));
        $junctionTargetColumns = array_map('strval', array_values($link));

        $result = [];
        /** @var array<string, array<string, mixed>> $tupleByKey */
        $tupleByKey = [];
        /** @var array<int, string|null> $parentKeyMap */
        $parentKeyMap = [];

        foreach ($parents as $parent) {
            $id = spl_object_id($parent);
            $result[$id] = [];
            $values = [];
            $skip = false;
            foreach ($parentAttributes as $attribute) {
                $value = $parent->getAttributeValue($attribute);
                if ($value === null) {
                    $skip = true;
                    break;
                }
                $values[] = $value;
            }
            if ($skip) {
                $parentKeyMap[$id] = null;
                continue;
            }
            $key = self::tupleKey($values);
            $parentKeyMap[$id] = $key;
            $tupleByKey[$key] = array_combine($junctionColumns, $values);
        }

        if ($tupleByKey === []) {
            return $result;
        }

        $connection = $query->db ?? ActiveRecord::getDb();
        $junction = new Query($connection);
        $junction->select('*')->from($viaTable);
        $where = self::buildCondition($junctionColumns, $tupleByKey);
        if ($query->viaOn !== null && $query->viaOn !== [] && $query->viaOn !== '') {
            $where = ['and', $where, $query->viaOn];
        }
        $junction->where($where);

        $junctionRows = $junction->all();

        /** @var array<string, list<string>> $parentToRelatedKeys */
        $parentToRelatedKeys = [];
        /** @var array<string, array<string, mixed>> $relatedKeyTuples */
        $relatedKeyTuples = [];
        if (is_array($junctionRows)) {
            foreach ($junctionRows as $junctionRow) {
                if (!is_array($junctionRow)) {
                    continue;
                }
                $parentValues = [];
                foreach ($junctionColumns as $column) {
                    $parentValues[] = $junctionRow[$column] ?? null;
                }
                $parentKey = self::tupleKey($parentValues);
                if (!isset($tupleByKey[$parentKey])) {
                    continue;
                }
                $targetValues = [];
                foreach ($junctionTargetColumns as $column) {
                    $targetValues[] = $junctionRow[$column] ?? null;
                }
                $relatedKey = self::tupleKey($targetValues);
                $relatedKeyTuples[$relatedKey] = array_combine($relatedColumns, $targetValues);
                $parentToRelatedKeys[$parentKey][] = $relatedKey;
            }
        }

        if ($relatedKeyTuples === []) {
            return $result;
        }

        $relatedQuery = clone $query;
        $relatedQuery->viaTable = null;
        $relatedQuery->viaLink = [];
        $relatedQuery->viaOn = null;
        $relatedQuery->limit = null;
        $relatedQuery->offset = null;
        $relatedQuery->andWhere(self::buildCondition($relatedColumns, $relatedKeyTuples));

        /** @var list<ActiveRecord|array<string, mixed>> $related */
        $related = $relatedQuery->all();
        /** @var array<string, list<ActiveRecord>> $grouped */
        $grouped = [];
        foreach ($related as $item) {
            if (!$item instanceof ActiveRecord) {
                continue;
            }
            $values = [];
            foreach ($relatedColumns as $column) {
                $values[] = $item->getAttributeValue($column);
            }
            $grouped[self::tupleKey($values)][] = $item;
        }

        foreach ($parents as $parent) {
            $id = spl_object_id($parent);
            $parentKey = $parentKeyMap[$id] ?? null;
            if ($parentKey === null) {
                continue;
            }
            foreach ($parentToRelatedKeys[$parentKey] ?? [] as $relatedKey) {
                foreach ($grouped[$relatedKey] ?? [] as $item) {
                    $result[$id][] = $item;
                }
            }
        }

        return $result;
    }

    /**
     * Builds an IN (single column) or OR-of-ANDs (composite) condition from key tuples.
     *
     * @param list<string> $columns
     * @param array<string, array<string, mixed>> $tuples key => [column => value]
     */
    private static function buildCondition(array $columns, array $tuples): mixed
    {
        if (\count($columns) === 1) {
            $column = $columns[0];
            $values = [];
            foreach ($tuples as $tuple) {
                $values[] = $tuple[$column];
            }
            $unique = array_values(array_unique($values, SORT_REGULAR));

            return ['in', $column, $unique];
        }

        $conditions = [];
        foreach ($tuples as $tuple) {
            $parts = [];
            foreach ($columns as $column) {
                $parts[] = ['=', $column, $tuple[$column]];
            }
            $conditions[] = ['and', ...$parts];
        }

        return \count($conditions) === 1 ? $conditions[0] : ['or', ...$conditions];
    }

    /**
     * Stable key for matching parent/related tuples (numeric int/string are normalized).
     *
     * @param list<mixed> $values
     */
    private static function tupleKey(array $values): string
    {
        $normalized = array_map(
            static fn (mixed $value): string => is_bool($value)
                ? ($value ? '1' : '0')
                : (is_scalar($value) ? (string) $value : ''),
            $values,
        );

        return (string) json_encode($normalized);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Query bound to an ActiveRecord model class; results are hydrated models.
 *
 * M18 additions: with() / joinWith() eager loading, asArray(), viaTable(),
 * batch() / each(), indexBy() (inherited), and count().
 *
 * @phpstan-type WithPath array{path: string, query: \Closure|null}
 */
final class ActiveQuery extends Query
{
    /** Soft-delete scope (M43): set by SoftDeletes::find() */
    public ?string $softDeleteColumn = null;

    public bool $withTrashed = false;

    public bool $onlyTrashed = false;

    /** Disables the soft-delete scope (keeps onlyTrashed if set). */
    public function withTrashed(bool $value = true): static
    {
        $this->withTrashed = $value;
        if ($value) {
            $this->onlyTrashed = false;
        }

        return $this;
    }

    /** Restricts to trashed rows only. */
    public function onlyTrashed(bool $value = true): static
    {
        $this->onlyTrashed = $value;

        return $this;
    }

    /** Applies the soft-delete condition to the final where. */
    private function applySoftDeleteScope(): void
    {
        if ($this->softDeleteColumn === null
            || ($this->withTrashed && !$this->onlyTrashed)) {
            return;
        }

        $connection = $this->db ?? $this->modelClass::getDb();
        $column = $connection->quoteColumnName($this->softDeleteColumn);

        if ($this->onlyTrashed) {
            $this->andWhere('(' . $column . ' IS NOT NULL)');
        } else {
            $this->andWhere('(' . $column . ' IS NULL)');
        }
    }

    /** @var array<string, string> relation link: related attribute => local (parent) attribute */
    public array $link = [];

    /** true when the relation returns a single model (belongsTo / hasOne) */
    public bool $single = false;

    /** junction table name for viaTable() relations */
    public ?string $viaTable = null;

    /** @var array<string, string> junction column => parent attribute */
    public array $viaLink = [];

    /** optional extra condition applied to the junction table */
    public mixed $viaOn = null;

    /** parent model used for lazy viaTable hydration */
    private ?ActiveRecord $parentModel = null;

    /** @var list<WithPath> */
    private array $with = [];

    private bool $asArray = false;

    /**
     * @param class-string<ActiveRecord> $modelClass
     */
    public function __construct(
        public string $modelClass,
        ?Connection $db = null,
    ) {
        parent::__construct($db ?? $modelClass::getDb());
        $this->from($modelClass::tableName());
    }

    // ---- eager loading ---------------------------------------------------------

    /**
     * Eager-loads relations (Yii2 style).
     *
     *   with('user')
     *   with(['user', 'comments'])
     *   with(['user' => fn (ActiveQuery $q) => $q->where(['status' => 1])])
     *   with('user.profile')
     *
     * @param string|array<int|string, string|\Closure> ...$with
     */
    public function with(string|array ...$with): static
    {
        foreach ($with as $item) {
            if (is_string($item)) {
                $this->addWithPath($item, null);
                continue;
            }
            foreach ($item as $key => $value) {
                if (is_int($key)) {
                    if (is_string($value)) {
                        $this->addWithPath($value, null);
                    }
                    continue;
                }
                $this->addWithPath((string) $key, $value instanceof \Closure ? $value : null);
            }
        }

        return $this;
    }

    private function addWithPath(string $path, ?\Closure $query): void
    {
        foreach (explode(',', $path) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $this->with[] = ['path' => $part, 'query' => $query];
            }
        }
    }

    /**
     * Joins related tables (direct relations only; viaTable relations fall back
     * to eager loading) and eager-loads the relation.
     *
     * @param string|array<int|string, mixed> $with relation name(s)
     */
    public function joinWith(string|array $with, string $type = 'INNER'): static
    {
        $paths = [];
        if (is_string($with)) {
            $paths[] = $with;
        } else {
            foreach ($with as $key => $value) {
                if (is_int($key) && is_string($value)) {
                    $paths[] = $value;
                } elseif (is_string($key)) {
                    $paths[] = $key;
                }
            }
        }

        $type = strtoupper($type) === 'LEFT' ? 'LEFT' : 'INNER';
        $modelClass = $this->modelClass;
        $connection = $this->db ?? $modelClass::getDb();
        $parentTable = $modelClass::tableName();

        foreach ($paths as $path) {
            $path = trim($path);
            if ($path === '') {
                continue;
            }
            $segments = explode('.', $path);
            $name = $segments[0];
            $dummy = new $modelClass();
            $relation = $dummy->getRelationQuery($name);

            if ($relation === null || $relation->viaTable !== null || !is_string($relation->from) || $relation->from === '') {
                $this->with($path);
                continue;
            }

            $relatedTable = $relation->from;
            $on = [];
            foreach ($relation->link as $relatedAttribute => $parentAttribute) {
                $on[] = $connection->quoteTableName($relatedTable) . '.' . $connection->quoteColumnName((string) $relatedAttribute)
                    . ' = ' . $connection->quoteTableName($parentTable) . '.' . $connection->quoteColumnName((string) $parentAttribute);
            }
            if ($on === []) {
                $this->with($path);
                continue;
            }

            $this->join[] = [$type, $relatedTable, implode(' AND ', $on)];
            if ($relation->where !== null && $relation->where !== []) {
                $this->andWhere($relation->where);
            }
            if ($relation->params !== []) {
                $this->params = array_merge($this->params, $relation->params);
            }
            $this->with($path);
        }

        return $this;
    }

    /**
     * Returns raw associative arrays instead of ActiveRecord models.
     */
    public function asArray(bool $value = true): static
    {
        $this->asArray = $value;

        return $this;
    }

    // ---- viaTable relations ----------------------------------------------------

    /**
     * Declares a junction-table relation.
     *
     *   $this->hasMany(Group::class, ['id' => 'group_id'])
     *       ->viaTable('user_group', ['user_id' => 'id'], ['user_group.active' => 1]);
     *
     * @param array<string, string> $link junction column => parent attribute
     */
    public function viaTable(string $table, array $link, mixed $on = null): static
    {
        $this->viaTable = $table;
        $this->viaLink = $link;
        $this->viaOn = $on;

        return $this;
    }

    // ---- relation query helpers ------------------------------------------------

    /**
     * @param array<int|string, mixed> $condition
     */
    public function onCondition(array $condition): static
    {
        $this->where = $this->where === null ? $condition : ['and', $this->where, $condition];

        return $this;
    }

    /**
     * Applies the hasMany/belongsTo link to this query (used for lazy loading).
     */
    public function hydrateLinkedFrom(object $model): static
    {
        if ($this->viaTable !== null) {
            $this->parentModel = $model instanceof ActiveRecord ? $model : null;

            return $this;
        }

        foreach ($this->link as $foreignAttribute => $localAttribute) {
            $value = $model->$localAttribute ?? null;
            $this->andWhere([$foreignAttribute => $value]);
        }

        return $this;
    }

    // ---- execution -------------------------------------------------------------

    /**
     * @return ActiveRecord|array<string, mixed>|null
     */
    public function one(): ActiveRecord|array|null
    {
        // 監査修正: one() がインスタンスを破壊的に変更していた(limit(1) と
        // ソフトデリート スコープが残留 → one() 後の all()/count() が正しくない値)
        $clone = clone $this;
        $clone->applySoftDeleteScope();
        $clone->limit(1);
        $rows = $clone->fetchRows();
        if ($rows === []) {
            return null;
        }

        $row = $rows[0];
        if ($this->asArray && $this->with === []) {
            return $row;
        }

        $model = $this->hydrateRow($row);
        if ($this->with !== []) {
            RelationLoader::load([$model], $this->with, $this->db);
        }

        return $this->asArray ? $this->modelToArray($model) : $model;
    }

    /**
     * @return array<int|string, ActiveRecord|array<string, mixed>>
     */
    public function all(): array
    {
        // one() 同様にクローンで実行し、インスタンスを破壊的に変更しない(監査修正)
        $clone = clone $this;
        $clone->applySoftDeleteScope();
        $rows = $clone->fetchRows();
        if ($rows === []) {
            return [];
        }

        if ($this->asArray && $this->with === []) {
            return $this->applyIndexBy($rows);
        }

        $models = [];
        foreach ($rows as $row) {
            $models[] = $this->hydrateRow($row);
        }
        if ($this->with !== []) {
            RelationLoader::load($models, $this->with, $this->db);
        }

        if ($this->asArray) {
            $arrays = [];
            foreach ($models as $model) {
                $arrays[] = $this->modelToArray($model);
            }

            return $this->applyIndexBy($arrays);
        }

        return $this->applyIndexBy($models);
    }

    /**
     * Iterates in batches ordered by the primary key (cursor pagination).
     *
     * @return \Generator<int, array<int|string, ActiveRecord|array<string, mixed>>>
     */
    public function batch(int $batchSize = 100): \Generator
    {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException('Batch size must be 1 or more.');
        }
        $pk = $this->primaryKeyColumn();
        $query = clone $this;
        $query->orderBy([$pk => 'ASC']);
        $query->limit = $batchSize;
        $query->offset = null;

        $last = null;
        while (true) {
            $page = clone $query;
            if ($last !== null) {
                $page->andWhere(['>', $pk, $last]);
            }
            $items = $page->all();
            if ($items === []) {
                break;
            }
            yield $items;
            if (\count($items) < $batchSize) {
                break;
            }

            $lastItem = end($items);
            $last = null;
            if (is_array($lastItem)) {
                $last = $lastItem[$pk] ?? null;
            } elseif ($lastItem instanceof ActiveRecord) {
                $last = $lastItem->getAttributeValue($pk);
            }
            if ($last === null) {
                break;
            }
        }
    }

    /**
     * Iterates model by model with a bounded batch size.
     *
     * @return \Generator<int, ActiveRecord|array<string, mixed>>
     */
    public function each(int $batchSize = 100): \Generator
    {
        foreach ($this->batch($batchSize) as $items) {
            foreach ($items as $item) {
                yield $item;
            }
        }
    }

    /**
     * @internal used by ActiveRecord relation hydration.
     */
    public function hydrateAll(): mixed
    {
        if ($this->viaTable !== null) {
            if ($this->parentModel === null) {
                return $this->single ? null : [];
            }
            $results = RelationLoader::loadViaForParents([$this->parentModel], $this);
            $list = $results[spl_object_id($this->parentModel)] ?? [];

            return $this->single ? ($list[0] ?? null) : $list;
        }

        if ($this->single) {
            return $this->one();
        }

        return $this->all();
    }

    public function count(): int
    {
        $this->applySoftDeleteScope();
        // plain Query: ActiveQuery's constructor requires a model class
        $countQuery = new Query($this->db);
        $countQuery->select = ['cnt' => 'COUNT(*)'];
        $countQuery->from = $this->from;
        $countQuery->where = $this->where;
        $countQuery->join = $this->join;
        $countQuery->params = $this->params;
        $countQuery->cacheDuration = $this->cacheDuration;

        return (int) ($countQuery->scalar() ?? 0);
    }

    /**
     * Returns the number of records; alias of count().
     */
    public function total(): int
    {
        return $this->count();
    }

    // ---- internals -------------------------------------------------------------

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateRow(array $row): ActiveRecord
    {
        $model = $this->modelClass::hydrate($row);
        \assert($model instanceof ActiveRecord);

        return $model;
    }

    /**
     * @param array<int|string, ActiveRecord|array<string, mixed>> $items
     * @return array<int|string, ActiveRecord|array<string, mixed>>
     */
    private function applyIndexBy(array $items): array
    {
        if ($this->indexBy === null) {
            return array_values($items);
        }
        $result = [];
        foreach ($items as $item) {
            $key = self::indexValue($item, $this->indexBy);
            if (is_int($key) || is_string($key)) {
                $result[$key] = $item;
            } else {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function modelToArray(ActiveRecord $model): array
    {
        $data = $model->toArray();
        foreach ($model->getPopulatedRelations() as $name => $value) {
            if ($value instanceof ActiveRecord) {
                $data[$name] = $this->modelToArray($value);
            } elseif (is_array($value)) {
                $items = [];
                foreach ($value as $key => $item) {
                    $items[$key] = $item instanceof ActiveRecord ? $this->modelToArray($item) : $item;
                }
                $data[$name] = $items;
            } else {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    private function primaryKeyColumn(): string
    {
        $pk = $this->modelClass::primaryKey();
        if (\count($pk) !== 1) {
            throw new DbException('batch()/each() require a single-column primary key on ' . $this->modelClass . '.');
        }

        return $pk[0];
    }
}

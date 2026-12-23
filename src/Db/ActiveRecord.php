<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Component;
use Oikaze\Events\Event;
use Oikaze\Base\ValidatableTrait;

/**
 * Yii2-like Active Record. Attributes are discovered from the table schema;
 * relations are declared as get{Relation}() methods returning hasMany/belongsTo.
 */
abstract class ActiveRecord extends Component implements \Oikaze\Validators\ValidatesModel
{
    use ValidatableTrait;

    private static ?Connection $sharedDb = null;

    private bool $__isNew = true;

    /** @var array<string, mixed> attribute => value */
    private array $__attributes = [];

    /** @var array<string, mixed> attribute => original value (for dirty tracking) */
    private array $__dirty = [];

    /** @var array<string, mixed> hydrated relations */
    private array $__related = [];

    public function __construct()
    {
        $this->ensureBehaviors();
    }

    // ---- configuration ---------------------------------------------------------

    public static function setDb(Connection $connection): void
    {
        self::$sharedDb = $connection;
    }

    public static function getDb(): Connection
    {
        if (self::$sharedDb === null) {
            throw new \Oikaze\Di\InvalidConfigException(
                'Set the default connection via ' . static::class . '::setDb(new Connection([...])).',
            );
        }

        return self::$sharedDb;
    }

    /** Whether a default connection was registered via setDb(). */
    public static function hasDb(): bool
    {
        return self::$sharedDb !== null;
    }

    abstract public static function tableName(): string;

    /** @return list<string> primary key column names */
    public static function primaryKey(): array
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
        if ($schema === null) {
            throw new \Oikaze\Db\DbException('Table "' . static::tableName() . '" does not exist in the schema.');
        }

        return $schema->primaryKey;
    }

    // ---- query building ---------------------------------------------------------

    public static function find(): ActiveQuery
    {
        $query = new ActiveQuery(static::class, self::$sharedDb);

        return $query;
    }

    /**
     * @param int|string|array<string, mixed> $condition
     * @return static|null
     */
    public static function findOne(int|string|array $condition): ?static
    {
        $query = static::find();

        if (is_array($condition) && self::isHash($condition)) {
            $query->where($condition);
        } else {
            $pk = static::primaryKey();
            $query->where([$pk[0] ?? 'id' => $condition]);
        }

        $result = $query->one();
        if ($result instanceof ActiveRecord) {
            /** @var static $result */
            return $result;
        }

        return null;
    }

    /**
     * @param int|string|array<string, mixed> $condition
     * @return list<static>
     */
    public static function findAll(int|string|array|null $condition = null): array
    {
        $query = static::find();

        if ($condition !== null) {
            if (is_array($condition) && self::isHash($condition)) {
                $query->where($condition);
            } else {
                $pk = static::primaryKey();
                $query->where([$pk[0] ?? 'id' => $condition]);
            }
        }

        /** @var list<static> */
        return array_values($query->all());
    }

    /**
     * @param array<mixed> $array
     */
    private static function isHash(array $array): bool
    {
        return !array_is_list($array);
    }

    // ---- attributes -----------------------------------------------------

    /**
     * @return list<string>
     */
    public function attributes(): array
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
        if ($schema === null) {
            return array_keys($this->__attributes);
        }

        return $schema->getColumnNames();
    }

    public function tableSchema(): TableSchema
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName()) ?? throw new \Oikaze\Db\DbException('Table "' . static::tableName() . '" not found.');
        return $schema;
    }

    private function columnType(string $attribute): string
    {
        $column = $this->tableSchema()->getColumn($attribute);

        return $column === null ? 'string' : ($column->phpType ?: 'string');
    }

    public function getAttribute(string $attribute): mixed
    {
        if (!array_key_exists($attribute, $this->__attributes)) {
            return null; // not loaded yet
        }

        return $this->__attributes[$attribute];
    }

    public function getAttributeValue(string $attribute): mixed
    {
        // Yii2 流ドット記法: 'category.name' / 'category.parent.name' のような
        // リレーション連鎖経由の値取得(M71)。hasAttribute は列名にドットを含まない
        // ため 'category.name' と素の列名の衝突は起きない
        if (str_contains($attribute, '.')) {
            return $this->resolveAttributePath($attribute);
        }

        if (array_key_exists($attribute, $this->__attributes)) {
            return $this->__attributes[$attribute];
        }

        if ($this->hasAttribute($attribute)) {
            return $this->getAttribute($attribute);
        }

        return null;
    }

    /**
     * 「リレーション.リレーション.列名」のドットパスを解決する(Yii2 の
     * DataColumn 'author.name' 相当)。中間の hasMany は最初の 1 件を採用する。
     * 存在しないリレーション/列は例外ではなく null(表示用途のため)。
     */
    private function resolveAttributePath(string $path): mixed
    {
        $segments = explode('.', $path);
        $last = array_pop($segments);
        $current = $this;

        foreach ($segments as $segment) {
            if (!$current->hasAttribute($segment) && $current->getRelationQuery($segment) === null) {
                // 未知のセグメントは例外ではなく null(表示用途のため)
                return null;
            }
            $value = $current->__get($segment);
            if (is_array($value)) {
                $value = $value[0] ?? null;
            }
            if (!$value instanceof self) {
                return null;
            }
            $current = $value;
        }

        // 末端: 列 or リレーション末端(hasOne → 実レコード、hasMany → 配列)
        if ($current->hasAttribute($last)) {
            return $current->getAttribute($last);
        }
        if ($current->getRelationQuery($last) === null) {
            return null;
        }
        $value = $current->__get($last);
        if ($value instanceof self || is_array($value)) {
            return $value;
        }

        return null;
    }

    /**
     * ドットパス末端の列ラベルを解決する。'category.name' → Category 型の
     * attributeLabels()['name']。リレーション連鎖は getRelationQuery() を辿る
     * (GridView ヘッダ等のラベル用。解決できないパスは '' を返す)。
     */
    public function getAttributePathLabel(string $path): string
    {
        $segments = explode('.', $path);
        $last = array_pop($segments);
        $class = static::class;

        foreach ($segments as $segment) {
            if (!is_subclass_of($class, self::class)) {
                return '';
            }
            $query = (new $class())->getRelationQuery($segment);
            if ($query === null || !is_subclass_of($query->modelClass, self::class)) {
                return '';
            }
            $class = $query->modelClass;
        }

        return (new $class())->getAttributeLabel($last);
    }

    public function setAttribute(string $attribute, mixed $value): void
    {
        // cast by detected column type
        if ($value !== null) {
            $value = match ($this->columnType($attribute)) {
                'integer' => (int) $value,
                'float' => (float) $value,
                'boolean' => (bool) $value,
                default => $value,
            };
        }

        $old = $this->__attributes[$attribute] ?? null;
        if ($old !== $value) {
            $this->__dirty[$attribute] ??= $old;
        }

        $this->__attributes[$attribute] = $value;
    }

    // ---- hydration (internal) ----------------------------------------------------

    /**
     * @internal loads a DB row into a new model instance (bypasses safe-attribute checks).
     *
     * @param array<string, mixed> $row
     */
    public static function hydrate(array $row): static
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
        $model = new static(); // @phpstan-ignore-line

        foreach ($row as $name => $value) {
            $name = (string) $name;
            if ($value !== null && $schema !== null) {
                $column = $schema->getColumn($name);
                if ($column !== null) {
                    $value = match ($column->phpType) {
                        'integer' => (int) $value,
                        'float' => (float) $value,
                        'boolean' => (bool) $value,
                        default => $value,
                    };
                }
            }
            $model->__attributes[$name] = $value;
        }

        $model->__isNew = false;
        $model->trigger(new \Oikaze\Events\Event('afterFind', $model));

        return $model;
    }

    public function hasAttribute(string $attribute): bool
    {
        return in_array($attribute, $this->attributes(), true);
    }

    /**
     * Attribute names to use for mass assignment:
     * - everything mentioned in rules() that exists as a column
     * - when no rules() are set at all: every schema column except the primary key
     *
     * @return list<string>
     */
    public function safeAttributes(?string $scenario = null): array
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
        if ($schema === null) {
            return [];
        }

        $columns = $schema->getColumnNames();
        $rules = $this->rules();

        if ($rules === []) {
            $safe = array_diff($columns, $schema->primaryKey);

            return array_values(array_filter($safe, $this->hasAttribute(...)));
        }

        $declared = [];
        foreach ($this->buildValidators() as $validator) {
            if ($validator->name === 'unsafe') {
                continue;
            }
            foreach ($validator->attributes() as $attribute) {
                // non-column declared properties (e.g. SearchModel range fields) count too
                $known = $this->hasAttribute($attribute) || property_exists($this, $attribute);
                if (!in_array($attribute, $declared, true) && $known) {
                    $declared[] = $attribute;
                }
            }
        }

        return $declared;
    }

    /**
     * Mass assignment from POST data.
     *
     * @param array<string, mixed> $data
     */
    public function load(array $data, ?string $formName = null): bool
    {
        $values = $formName === null ? $data : ($data[$formName] ?? []);
        $this->setAttributes($values);

        return $values !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->__attributes;
    }

    public function isNewRecord(): bool
    {
        return $this->__isNew;
    }

    /**
     * @return int|string|null the first primary key value
     */
    /**
     * select フィルタ用の pk => label マップ（GridView の FK 列などで使用）。
     *
     * @param string|null $labelAttribute 表示カラム名（null = labelAttribute() 推定）
     * @return array<int|string, string>
     */
    public static function dropdown(int $limit = 100, ?string $labelAttribute = null): array
    {
        $label = $labelAttribute ?? static::labelAttribute();
        $map = [];

        foreach (static::find()->orderBy([$label => 'ASC'])->limit($limit)->all() as $row) {
            if (!$row instanceof ActiveRecord) {
                continue;
            }
            $pk = $row->getPrimaryKey();
            if ($pk === null) {
                continue;
            }
            $map[$pk] = (string) $row->getAttributeValue($label);
        }

        return $map;
    }

    /** 表示に適した属性（name/title/label/email → 最初の非 PK 列） */
    public static function labelAttribute(): string
    {
        $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
        if ($schema === null) {
            return static::primaryKey()[0] ?? 'id';
        }

        $names = $schema->getColumnNames();
        $lowered = array_map('strtolower', $names);

        foreach (['name', 'title', 'label', 'email'] as $preferred) {
            foreach ($names as $index => $name) {
                if ($lowered[$index] === $preferred && !in_array($name, $schema->primaryKey, true)) {
                    return $name;
                }
            }
        }

        $first = array_values(array_diff($names, $schema->primaryKey));

        return $first[0] ?? (string) ($schema->primaryKey[0] ?? 'id');
    }

    public function getPrimaryKey(): int|string|null
    {
        $pk = static::primaryKey();
        if ($pk === []) {
            return null;
        }

        $value = $this->__attributes[$pk[0]] ?? null;

        return is_int($value) || is_string($value) ? $value : null;
    }

    public function hasPrimaryKey(): bool
    {
        return static::primaryKey() !== [] && $this->getPrimaryKey() !== null;
    }

    public function isDirty(string $attribute): bool
    {
        return array_key_exists($attribute, $this->__dirty);
    }

    /**
     * @return array<string, mixed> dirty attributes with their original values
     */
    public function getDirtyAttributes(): array
    {
        return $this->__dirty;
    }

    // ---- magic access (Component::get/set interop) ----------------------------

    public function __get(string $name): mixed
    {
        // attributes take precedence over getters (avoids recursive loops like getId())
        if ($this->hasAttribute($name)) {
            return $this->getAttribute($name);
        }

        // populated relations (eager loading or previous lazy load)
        if (array_key_exists($name, $this->__related)) {
            return $this->__related[$name];
        }

        // relations: get{Camel}() returning ActiveQuery
        $getter = 'get' . ucfirst($name);
        if (method_exists($this, $getter)) {
            $value = $this->$getter();
            if ($value instanceof ActiveQuery) {
                $value->hydrateLinkedFrom($this);
                $result = $value->hydrateAll();
                $this->__related[$name] = $result;

                return $result;
            }

            return $value;
        }

        return parent::__get($name);
    }

    public function __set(string $name, mixed $value): void
    {
        if ($this->hasAttribute($name)) {
            $this->setAttribute($name, $value);

            return;
        }

        parent::__set($name, $value);
    }

    public function __isset(string $name): bool
    {
        if ($this->hasAttribute($name)) {
            return $this->getAttribute($name) !== null;
        }
        if (array_key_exists($name, $this->__related)) {
            return $this->__related[$name] !== null;
        }

        return parent::__isset($name);
    }

    // ---- relations ---------------------------------------------------------------

    /**
     * Resolves a Yii2-style relation getter (getXxx(): ActiveQuery) without
     * populating it. Returns null for non-query getters (legacy model-returning
     * getters, plain attributes).
     *
     * @internal used by RelationLoader / ActiveQuery::with()
     */
    public function getRelationQuery(string $name): ?ActiveQuery
    {
        $getter = 'get' . ucfirst($name);
        if (!method_exists($this, $getter)) {
            return null;
        }
        $method = new \ReflectionMethod($this, $getter);
        $returnType = $method->getReturnType();
        if ($returnType instanceof \ReflectionNamedType && !$returnType->isBuiltin()) {
            $typeName = $returnType->getName();
            if ($typeName !== ActiveQuery::class && !is_subclass_of($typeName, ActiveQuery::class)) {
                return null;
            }
        }
        $value = $this->$getter();

        return $value instanceof ActiveQuery ? $value : null;
    }

    /**
     * Sets a populated relation value (used by eager loading).
     */
    public function populateRelation(string $name, mixed $value): void
    {
        $this->__related[$name] = $value;
    }

    public function setRelated(string $name, mixed $value): static
    {
        $this->__related[$name] = $value;

        return $this;
    }

    public function getRelated(string $name, bool $refresh = false): mixed
    {
        if ($refresh) {
            unset($this->__related[$name]);
        }
        if (array_key_exists($name, $this->__related)) {
            return $this->__related[$name];
        }

        return $this->__get($name);
    }

    public function isRelationPopulated(string $name): bool
    {
        return array_key_exists($name, $this->__related);
    }

    /**
     * @return array<string, mixed> all populated relation values (name => value)
     */
    public function getPopulatedRelations(): array
    {
        return $this->__related;
    }

    public function unsetRelation(string $name): static
    {
        unset($this->__related[$name]);

        return $this;
    }

    public function unsetRelations(): static
    {
        $this->__related = [];

        return $this;
    }

    /**
     * @param class-string<ActiveRecord> $class
     * @param array<string, string> $link foreign attribute => local attribute
     */
    protected function hasMany(string $class, array $link): ActiveQuery
    {
        $query = $class::find();
        $query->link = $link;
        $query->single = false;

        return $query;
    }

    /**
     * @param class-string<ActiveRecord> $class
     * @param array<string, string> $link foreign attribute => local attribute
     */
    protected function belongsTo(string $class, array $link): ActiveQuery
    {
        $query = $class::find();
        $query->link = $link;
        $query->single = true;

        return $query;
    }

    /**
     * 1:1 relation (Yii2 style; same shape as belongsTo).
     *
     * @param class-string<ActiveRecord> $class
     * @param array<string, string> $link related attribute => local attribute
     */
    protected function hasOne(string $class, array $link): ActiveQuery
    {
        return $this->belongsTo($class, $link);
    }

    // ---- persistence ----------------------------------------------------------------

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        if ($this->__isNew) {
            return $this->insertInternal(false);
        }

        return $this->updateInternal(false);
    }

    /**
     * Inserts the record without validation.
     */
    public function insert(): bool
    {
        return $this->insertInternal(true);
    }

    /**
     * Updates the record without validation.
     */
    public function update(): bool
    {
        return $this->updateInternal(true);
    }

    private function insertInternal(bool $runValidation): bool
    {
        if ($runValidation && !$this->validate()) {
            return false;
        }

        if (!$this->beforeSave(true)) {
            return false;
        }

        $this->trigger(new Event('beforeInsert', $this));

        $builder = new QueryBuilder(static::getDb());
        [$sql, $params] = $builder->buildInsert(static::tableName(), $this->__attributes);

        static::getDb()->createCommand()->setSql($sql)->bindValues($params)->execute();

        // refresh with auto-generated values — only when the PK is an
        // auto-increment column (natural/assigned keys must keep the value we
        // inserted; lastInsertId() may return "0" or a stale id otherwise)
        $pk = static::primaryKey();
        if ($pk !== []) {
            $schema = static::getDb()->getSchema()->getTableSchema(static::tableName());
            $pkColumn = $schema->columns[$pk[0]] ?? null;
            $autoIncrement = $pkColumn !== null && $pkColumn->isAutoIncrement;
            $lastId = '';
            if ($autoIncrement) {
                $lastId = (string) static::getDb()->getPdo()->lastInsertId();
            }
            if ($lastId !== '' && $lastId !== '0') {
                $this->__attributes[$pk[0]] = is_numeric($lastId) ? (int) $lastId : $lastId;
            }
        }

        $this->__dirty = [];
        $this->__isNew = false;

        $this->afterSave(true);
        $this->trigger(new Event('afterInsert', $this));

        return true;
    }

    private function updateInternal(bool $runValidation): bool
    {
        if ($this->__dirty === []) {
            return true; // nothing to update
        }

        if ($runValidation && !$this->validate()) {
            return false;
        }

        if (!$this->beforeSave(false)) {
            return false;
        }

        $this->trigger(new Event('beforeUpdate', $this));

        $builder = new QueryBuilder(static::getDb());
        $changes = [];
        foreach ($this->__dirty as $attribute => $original) {
            $changes[$attribute] = $this->__attributes[$attribute];
        }

        // M27 optimistic locking: condition on the current version and set version+1
        $lock = $this->optimisticLock();
        $oldVersion = null;
        $condition = $this->keyCondition();

        if ($lock !== null && $lock !== '') {
            if (!array_key_exists($lock, $this->__attributes)) {
                throw new DbException("Optimistic lock column \"$lock\" is not loaded.");
            }
            $rawVersion = $this->__attributes[$lock];
            if (!is_numeric($rawVersion)) {
                throw new DbException("Optimistic lock column \"$lock\" must hold a numeric version.");
            }
            $oldVersion = (int) $rawVersion;
            $this->__attributes[$lock] = $oldVersion + 1;
            unset($this->__dirty[$lock]); // handled below via $changes
            $changes[$lock] = $oldVersion + 1;
            $condition = ['and', $condition, [$lock => $oldVersion]];
        }

        [$sql, $params] = $builder->buildUpdate(
            static::tableName(),
            $changes,
            $condition,
        );

        $rows = static::getDb()->createCommand()->setSql($sql)->bindValues($params)->execute();

        if ($lock !== null && $lock !== '' && $rows === 0) {
            $this->__attributes[$lock] = $oldVersion; // revert the in-memory bump

            throw new StaleObjectException(
                'The ' . static::tableName() . ' record being updated is outdated (version ' . $oldVersion . ').',
            );
        }

        $this->__dirty = [];

        $this->afterSave(false);
        $this->trigger(new Event('afterUpdate', $this));

        return $rows >= 0;
    }

    public function delete(): bool
    {
        if ($this->__isNew) {
            throw new DbException('Cannot delete a new record (not yet inserted).');
        }
        $this->trigger(new Event('beforeDelete', $this));
        if (!$this->beforeDelete()) {
            return false;
        }
        $this->deleteInternal();
        $this->afterDelete();
        $this->trigger(new Event('afterDelete', $this));

        return true;
    }

    /** @internal the physical DELETE (used by delete() and SoftDeletes::forceDelete()) */
    public function deleteInternal(): void
    {
        $builder = new QueryBuilder(static::getDb());
        [$sql, $params] = $builder->buildDelete(
            static::tableName(),
            $this->keyCondition(),
        );
        static::getDb()->createCommand()->setSql($sql)->bindValues($params)->execute();
    }

    // ---- M27: bulk operations / optimistic locking ----------------------------

    /**
     * Yii2-style bulk update; returns affected rows. An empty condition
     * updates every row (like Yii2).
     *
     * @param array<string, mixed> $attributes
     * @param array<int|string, mixed>|string $condition
     * @param array<string, mixed> $params
     */
    public static function updateAll(array $attributes, array|string $condition = [], array $params = []): int
    {
        [$sql, $bound] = (new QueryBuilder(static::getDb()))->buildUpdate(static::tableName(), $attributes, $condition);

        return static::getDb()->createCommand()->setSql($sql)->bindValues([...$bound, ...$params])->execute();
    }

    /**
     * Counter bulk update (`col = col + delta`).
     *
     * @param array<string, int> $counters
     * @param array<int|string, mixed>|string $condition
     * @param array<string, mixed> $params
     */
    public static function updateAllCounters(array $counters, array|string $condition = [], array $params = []): int
    {
        [$sql, $bound] = (new QueryBuilder(static::getDb()))->buildUpdateCounters(static::tableName(), $counters, $condition);

        return static::getDb()->createCommand()->setSql($sql)->bindValues([...$bound, ...$params])->execute();
    }

    /**
     * Yii2-style bulk delete; returns affected rows. An empty condition
     * deletes every row (like Yii2).
     *
     * @param array<int|string, mixed>|string $condition
     * @param array<string, mixed> $params
     */
    public static function deleteAll(array|string $condition = [], array $params = []): int
    {
        [$sql, $bound] = (new QueryBuilder(static::getDb()))->buildDelete(static::tableName(), $condition);

        return static::getDb()->createCommand()->setSql($sql)->bindValues([...$bound, ...$params])->execute();
    }

    /**
     * Increments (or decrements, with negative deltas) counter columns of this
     * record, then syncs the in-memory values.
     *
     * @param array<string, int> $counters
     */
    public function updateCounters(array $counters): bool
    {
        if ($counters === []) {
            return true;
        }

        [$sql, $bound] = (new QueryBuilder(static::getDb()))
            ->buildUpdateCounters(static::tableName(), $counters, $this->keyCondition());
        $rows = static::getDb()->createCommand()->setSql($sql)->bindValues($bound)->execute();

        if ($rows === 0) {
            return false;
        }

        foreach ($counters as $column => $delta) {
            $this->__attributes[$column] = ($this->__attributes[$column] ?? 0) + $delta;
            unset($this->__dirty[$column]);
        }

        return true;
    }

    /**
     * Reloads the record from the database (attributes, dirty state and
     * related data are reset). Returns false when the row is gone.
     */
    public function refresh(): bool
    {
        $fresh = static::findOne($this->keyCondition());
        if ($fresh === null) {
            return false;
        }

        $this->__attributes = $fresh->__attributes;
        $this->__dirty = [];
        $this->__related = [];
        $this->__isNew = false;

        return true;
    }

    /**
     * Override to return the version column for optimistic locking (M27):
     *
     *   protected function optimisticLock(): ?string { return 'version'; }
     *
     * A concurrent update that already bumped the version makes update()/save()
     * fail with StaleObjectException.
     */
    protected function optimisticLock(): ?string
    {
        return null;
    }

    /**
     * @return array<string, int|string|null>
     */
    public function keyCondition(): array
    {
        $pk = static::primaryKey();
        if ($pk === []) {
            throw new DbException('Table "' . static::tableName() . '" has no primary key.');
        }

        $condition = [];
        foreach ($pk as $column) {
            if (!array_key_exists($column, $this->__attributes)) {
                throw new DbException("Primary key column \"$column\" is not set.");
            }
            $condition[$column] = $this->__attributes[$column];
        }

        return $condition;
    }

    // ---- hooks -----------------------------------------------------------------------

    protected function beforeSave(bool $insert): bool
    {
        return true;
    }

    protected function afterSave(bool $insert): void
    {
    }

    protected function beforeDelete(): bool
    {
        return true;
    }

    protected function afterDelete(): void
    {
    }
}

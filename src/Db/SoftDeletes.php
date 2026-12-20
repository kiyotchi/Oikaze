<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Soft deletes (M43). Attach to an ActiveRecord whose table has a
 * `deleted_at` (integer timestamp) column:
 *
 *   final class Post extends ActiveRecord
 *   {
 *       use SoftDeletes;
 *
 *       public static function tableName(): string { return 'posts'; }
 *   }
 *
 * - `$post->delete()` stamps `deleted_at` (single UPDATE);
 *   `$post->forceDelete()` runs the real DELETE.
 * - `find()/findOne()/findAll()` and `count()` exclude trashed rows;
 *   `Post::find()->withTrashed()` / `->onlyTrashed()` opt back in.
 * - `$post->restore()` clears `deleted_at`, `trashed()` reports the state.
 *
 * Migration helper: `'deleted_at' => $this->softDeletes()`.
 */
trait SoftDeletes
{
    /** Column holding the soft-delete timestamp. */
    public static function softDeleteColumn(): ?string
    {
        return 'deleted_at';
    }

    /** Marks find()/findOne()/findAll()/count() queries with the scope. */
    public static function find(): ActiveQuery
    {
        $query = parent::find();
        $query->softDeleteColumn = static::softDeleteColumn();

        return $query;
    }

    /**
     * Soft delete: stamp the column and persist (bulk-safe, no full save()).
     */
    public function delete(): bool
    {
        if ($this->trashed()) {
            return true; // already trashed — idempotent
        }

        $this->trigger(new \Oikaze\Events\Event('beforeDelete', $this));
        if (!$this->beforeDelete()) {
            return false;
        }

        $column = (string) static::softDeleteColumn();
        [$sql, $params] = (new QueryBuilder(static::getDb()))->buildUpdate(
            static::tableName(),
            [$column => time()],
            $this->keyCondition(),
        );
        static::getDb()->createCommand()->setSql($sql)->bindValues($params)->execute();

        $this->setAttribute($column, time());

        $this->trigger(new \Oikaze\Events\Event('afterDelete', $this));

        return true;
    }

    /** Physical DELETE regardless of the soft-delete column. */
    public function forceDelete(): bool
    {
        if ($this->isNewRecord()) {
            throw new DbException('Cannot delete a new record (not yet inserted).');
        }
        $this->trigger(new \Oikaze\Events\Event('beforeDelete', $this));
        if (!$this->beforeDelete()) {
            return false;
        }
        $this->deleteInternal();
        $this->afterDelete();
        $this->trigger(new \Oikaze\Events\Event('afterDelete', $this));

        return true;
    }

    /** Clears the soft-delete marker and persists. */
    public function restore(): bool
    {
        $column = (string) static::softDeleteColumn();
        [$sql, $params] = (new QueryBuilder(static::getDb()))->buildUpdate(
            static::tableName(),
            [$column => null],
            $this->keyCondition(),
        );
        static::getDb()->createCommand()->setSql($sql)->bindValues($params)->execute();

        $this->setAttribute($column, null);

        return true;
    }

    public function trashed(): bool
    {
        $value = $this->getAttributeValue((string) static::softDeleteColumn());

        return is_numeric($value) && (int) $value > 0;
    }
}

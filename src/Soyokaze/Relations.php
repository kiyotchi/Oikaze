<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Schema;
use Oikaze\Db\TableSchema;

/**
 * FK → model resolution shared by the model / CRUD generators (M10).
 *
 * A related model is recognised when:
 *   1. the naming convention (`Inflector::modelClass($table)`) matches an
 *      autoloadable ActiveRecord subclass, or
 *   2. the convention file exists in the model output directory of a generator
 *      (generated in the same run, not yet autoloadable).
 *
 * Foreign keys to tables without a model are reported as "skipped" so a later
 * regeneration can pick them up once the related model exists.
 */
final class Relations
{
    /** @return list<array{0: string, 1: string}> FK [column, referenced table] pairs */
    public static function foreignKeyPairs(TableSchema $schema): array
    {
        $pairs = [];
        foreach ($schema->foreignKeys as $foreignKey) {
            $columns = $foreignKey['columns'] ?? [];
            if ((array) $columns === [] || \count($columns) !== 1) {
                continue; // composite FK unsupported
            }
            $referencedTable = (string) ($foreignKey['refTable'] ?? '');
            if ($referencedTable === '') {
                continue;
            }
            $pairs[] = [(string) $columns[0], $referencedTable];
        }

        return $pairs;
    }

    /**
     * FK pairs of other tables pointing at `$table` (for hasMany generation).
     *
     * @return list<array{0: string, 1: string}> [child table, child FK column]
     */
    public static function childForeignKeys(Connection $connection, string $table): array
    {
        $pairs = [];

        foreach ($connection->getSchema()->getTableNames() as $otherTable) {
            if (strcasecmp($otherTable, $table) === 0) {
                continue;
            }
            $schema = $connection->getSchema()->getTableSchema($otherTable);
            if ($schema === null) {
                continue;
            }
            foreach (self::foreignKeyPairs($schema) as [$column, $referencedTable]) {
                if (strcasecmp($referencedTable, $table) === 0) {
                    $pairs[] = [$otherTable, $column];
                }
            }
        }

        return $pairs;
    }

    /**
     * AR model class for `$table`, or null when none is known/exists.
     *
     * @param string|null $modelNamespace namespace generated models land in
     * @param string|null $outputDir directory generated models land in
     */
    public static function findRelatedModelClass(
        Connection $connection,
        string $table,
        ?string $modelNamespace = null,
        ?string $outputDir = null,
    ): ?string {
        $className = Inflector::modelClass($table);

        // 1) convention-based candidate in the generator's own namespace
        if ($modelNamespace !== null) {
            $candidate = rtrim($modelNamespace, '\\') . '\\' . $className;
            if (class_exists($candidate) && self::isActiveRecord($candidate)) {
                return $candidate;
            }
            if ($outputDir !== null && is_file(rtrim($outputDir, '/') . '/' . $className . '.php')) {
                // generated in this run (file exists, class not yet loaded)
                return $candidate;
            }
        }

        // 2) any autoloaded ActiveRecord whose tableName matches
        //    （スキャンは generator 自身の namespace/出力先に限定 — 古い tmpDir 由来の
        //     事故的ヒットを防ぐ）
        foreach (\get_declared_classes() as $candidate) {
            if (!self::isActiveRecord($candidate)) {
                continue;
            }
            if ($modelNamespace !== null && !str_starts_with($candidate, rtrim($modelNamespace, '\\') . '\\')) {
                continue;
            }
            if (strcasecmp($candidate::tableName(), $table) === 0) {
                return $candidate;
            }
        }

        return null;
    }

    private static function isActiveRecord(string $class): bool
    {
        return is_subclass_of($class, ActiveRecord::class);
    }

    /** belongsTo method name: users → getUser（衝突時はカラム名由来） */
    public static function belongsToMethod(string $column, string $referencedTable): string
    {
        return 'get' . ucfirst(Inflector::modelClass($referencedTable));
    }

    /** belongsTo method fallback: getUserId（同名メソッドが既にあるとき） */
    public static function belongsToMethodFallback(string $column): string
    {
        return 'get' . ucfirst(Inflector::id2camel(preg_replace('/_id$/', '', $column) ?? $column, '_'));
    }

    /** hasMany method name: child table posts → getPosts（衝突時はカラム名由来） */
    public static function hasManyMethod(string $childTable): string
    {
        return 'get' . ucfirst(Inflector::id2Pascal($childTable, '_'));
    }

    /** label 判定: name/title/label/email → 最初の非 PK 列 */
    public static function labelAttribute(Connection $connection, string $table): string
    {
        $schema = $connection->getSchema()->getTableSchema($table);
        if ($schema === null) {
            return 'id';
        }

        $names = $schema->getColumnNames();

        foreach (['name', 'title', 'label', 'email'] as $preferred) {
            foreach ($schema->getColumnNames() as $candidate) {
                if (strpos($candidate, $preferred) === 0 && !in_array($candidate, $schema->primaryKey, true)) {
                    return $candidate;
                }
            }
        }

        $first = array_values(array_diff($schema->getColumnNames(), $schema->primaryKey));

        return $first[0] ?? (string) ($schema->primaryKey[0] ?? 'id');
    }

    /** route id of a model's table: users → users, blog_posts → blog-posts */
    public static function routeForTable(string $table): string
    {
        $kebab = Inflector::camel2id($table, '_');

        return str_replace('_', '-', strtolower($kebab));
    }
}

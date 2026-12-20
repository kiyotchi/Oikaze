<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Base class for schema introspection; caches loaded TableSchema objects.
 */
abstract class Schema
{
    /** @var array<string, TableSchema> */
    protected array $tableCache = [];

    public function __construct(protected readonly Connection $connection)
    {
    }

    /**
     * @return list<string> unquoted table names
     */
    abstract public function getTableNames(): array;

    public function getTableSchema(string $name): ?TableSchema
    {
        $key = strtolower($name);
        if (isset($this->tableCache[$key])) {
            return $this->tableCache[$key];
        }

        $cache = $this->connection->getCache();
        if ($cache !== null && $this->connection->schemaCacheDuration > 0) {
            $cacheKey = 'schema.' . hash(
                'sha256',
                $this->connection->getDriverName() . "\0" . $this->connection->dsn . "\0" . $key,
            );
            $schema = $cache->getOrSet(
                $cacheKey,
                fn (): ?TableSchema => $this->loadTableSchema($name),
                $this->connection->schemaCacheDuration,
            );
            if ($schema instanceof TableSchema) {
                $this->tableCache[$key] = $schema;

                return $schema;
            }

            return null;
        }

        $schema = $this->loadTableSchema($name);
        if ($schema === null) {
            return null;
        }
        $this->tableCache[$key] = $schema;

        return $schema;
    }

    abstract protected function loadTableSchema(string $name): ?TableSchema;

    /**
     * Maps a DBMS type to a PHP type.
     *
     * @return string integer|float|boolean|string
     */
    protected static function phpType(string $dbType): string
    {
        $t = strtolower(preg_replace('/\(.*\)/', '', $dbType) ?? $dbType);
        if ($t === '') {
            return 'string';
        }
        if (in_array($t, ['int', 'integer', 'smallint', 'mediumint', 'tinyint', 'unsigned int'], true)) {
            $t = 'integer';
        } elseif (in_array($t, ['bigint'], true)) {
            $t = 'integer';
        } elseif (str_contains($t, 'dec') || str_contains($t, 'float') || str_contains($t, 'double')) {
            $t = 'float';
        }

        return $t;
    }

    public function getSchemaBuilder(): SchemaBuilder
    {
        return new SchemaBuilder($this->connection);
    }
}

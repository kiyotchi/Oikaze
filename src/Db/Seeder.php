<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Base class for seeders (M40):
 *
 *   final class UsersSeeder extends Seeder
 *   {
 *       public function run(): void
 *       {
 *           $this->batchInsert('users', [
 *               ['name' => 'Taro', 'email' => 'taro@example.com'],
 *           ]);
 *       }
 *   }
 *
 * `DatabaseSeeder` calls other seeders with $this->call(UsersSeeder::class).
 */
abstract class Seeder
{
    protected readonly Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    abstract public function run(): void;

    /**
     * Runs other seeders in order (each in a transaction, like migrations).
     *
     * @param list<class-string<self>> $classes
     */
    public function call(array $classes): void
    {
        foreach ($classes as $class) {
            if (!is_subclass_of($class, self::class)) {
                throw new \Oikaze\Base\InvalidConfigException(
                    "Seeder \"$class\" is missing or does not extend " . self::class . '.',
                );
            }
            (new $class($this->connection))->run();
            echo \Oikaze\Base\I18N::translate('cli', 'dbSeedDone', ['seeder' => $class]) . "\n";
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    public function insert(string $table, array $row): int
    {
        [$sql, $params] = (new QueryBuilder($this->connection))->buildInsert($table, $row);

        return $this->connection->createCommand()->setSql($sql)->bindValues($params)->execute();
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function batchInsert(string $table, array $rows): int
    {
        if ($rows === []) {
            return 0; // scaffolds start empty
        }
        [$sql, $params] = (new QueryBuilder($this->connection))->buildBatchInsert($table, $rows);

        return $this->connection->createCommand()->setSql($sql)->bindValues($params)->execute();
    }

    /**
     * Empties the table before seeding (idempotent seeds).
     */
    public function truncate(string $table): void
    {
        (new SchemaBuilder($this->connection))->truncateTable($table);
    }
}

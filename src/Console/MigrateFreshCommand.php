<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Migrator;
use Oikaze\Db\SchemaBuilder;

/**
 * `migrate:fresh`: drops every table (except the migration history) and
 * re-applies all migrations — the clean-database workflow.
 *
 *   bin/oikaze migrate:fresh --confirm [--path=app/migrations]
 */
final class MigrateFreshCommand extends Command
{
    public function name(): string
    {
        return 'migrate:fresh';
    }

    public function describe(): string
    {
        return 'Drop all tables and re-run every migration (`--confirm --path=app/migrations`)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--confirm' => 'required: actually drop and re-migrate',
            '--path=DIR' => 'migrations directory (default: app/migrations)',
            '--config=FILE' => 'database config (falls back to OIKAZE_DB_DSN)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $path = $this->optValue($args, 'path', 'app/migrations') ?? 'app/migrations';

        if (!$this->hasFlag($args, '--confirm', '-f')) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'migrateFreshConfirmRequired') . "\n");

            return 2;
        }

        $connection = $this->connectionFromArgs($args);
        $historyTable = 'migration';
        $builder = new SchemaBuilder($connection);

        $dropped = [];
        foreach ($connection->getSchema()->getTableNames() as $table) {
            if ($table === $historyTable) {
                continue;
            }
            $builder->dropTable($table);
            $dropped[] = (string) $table;
        }

        if ($dropped === []) {
            echo \Oikaze\Base\I18N::translate('cli', 'migrateFreshNothingToDrop') . "\n";
        } else {
            echo \Oikaze\Base\I18N::translate('cli', 'migrateFreshDropped', ['tables' => implode(', ', $dropped)]) . "\n";
        }

        // the history table survives; its rows must go (every table is empty again)
        if (in_array($historyTable, $connection->getSchema()->getTableNames(), true)) {
            $connection->createCommand()
                ->setSql('DELETE FROM ' . $connection->quoteTableName($historyTable))
                ->execute();
        }

        $applied = (new Migrator($connection, $path))->up();
        if ($applied === []) {
            echo \Oikaze\Base\I18N::translate('cli', 'migrateNoNew') . "\n";
        } else {
            foreach ($applied as $version) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateApplied', ['version' => $version]) . "\n";
            }
        }

        return 0;
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Migrator;

/**
 * `db/migrate`: applies (or rolls back) migrations.
 */
final class MigrateCommand extends Command
{
    public function name(): string
    {
        return 'db/migrate';
    }

    public function describe(): string
    {
        return 'Apply pending migrations (`--path=migrations [--down=N]`; DB from .env OIKAZE_DB_DSN or --config=)';
    }

    public function run(array $args = []): int
    {
        $path = $this->optValue($args, 'path', 'app/migrations') ?? 'app/migrations';
        $down = (int) ($this->optValue($args, 'down', '0') ?? 0);

        $connection = $this->connectionFromArgs($args);
        $migrator = new Migrator($connection, $path);

        if ($down > 0) {
            $rolled = $migrator->down($down);
            if ($rolled === []) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateNothingToRollback') . "\n";
            } else {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateRolledBack', ['versions' => implode(', ', $rolled)]) . "\n";
            }

            return 0;
        }

        $applied = $migrator->up();

        if ($applied === []) {
            echo \Oikaze\Base\I18N::translate('cli', 'migrateNoNew') . "\n";

            return 0;
        }

        foreach ($applied as $version) {
            echo \Oikaze\Base\I18N::translate('cli', 'migrateApplied', ['version' => $version]) . "\n";
        }

        return 0;
    }
}

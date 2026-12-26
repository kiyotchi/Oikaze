<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Migrator;

/**
 * `db/migrate`: applies (or rolls back) migrations (M87):
 * `--up=N` applies only N pending, `--down=N` rolls back N, `--history`
 * prints applied/pending versions.
 */
final class MigrateCommand extends Command
{
    public function name(): string
    {
        return 'db/migrate';
    }

    public function describe(): string
    {
        return 'Apply pending migrations (`<バージョン>`=そこまで適用 `--up=N` `--down=N` `--down-to=V` `--history`; DB from .env OIKAZE_DB_DSN or --config=)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--path=DIR' => 'migrations directory (default: app/migrations)',
            '--up=N' => 'apply at most N pending migrations (default: all)',
            '--down=N' => 'roll back N applied migrations (newest first)',
            '--down-to=VERSION' => 'roll back applied versions newer than VERSION (leaves VERSION applied)',
            '--history' => 'list applied and pending versions, then exit',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $path = $this->optValue($args, 'path', 'app/migrations') ?? 'app/migrations';
        $down = (int) ($this->optValue($args, 'down', '0') ?? 0);
        $upLimit = (int) ($this->optValue($args, 'up', '0') ?? 0);

        $connection = $this->connectionFromArgs($args);
        $migrator = new Migrator($connection, $path);

        // 位置引数: バージョン指定の up(そのバージョンまで適用・含む)
        $positional = $this->positionals($args)[0] ?? '';
        if ($positional !== '') {
            $applied = $migrator->upTo($positional);
            if ($applied === []) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateNoNew') . "\n";

                return 0;
            }
            foreach ($applied as $version) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateApplied', ['version' => $version]) . "\n";
            }

            return 0;
        }

        if ($this->hasFlag($args, '--history')) {
            $applied = $migrator->getAppliedVersions();
            $pending = array_values(array_filter(
                array_keys($migrator->discoverMigrations()),
                static fn (string $version): bool => !in_array($version, $applied, true),
            ));
            foreach ($applied as $version) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateHistoryApplied', ['version' => $version]) . "\n";
            }
            foreach ($pending as $version) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateHistoryPending', ['version' => $version]) . "\n";
            }
            if ($applied === [] && $pending === []) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateNoNew') . "\n";
            }

            return 0;
        }

        $downTo = (string) ($this->optValue($args, 'down-to', '') ?? '');
        if ($downTo !== '') {
            $rolled = $migrator->downTo($downTo);
            if ($rolled === []) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateNothingToRollback') . "\n";
            } else {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateRolledBack', ['versions' => implode(', ', $rolled)]) . "\n";
            }

            return 0;
        }

        if ($down > 0) {
            $rolled = $migrator->down($down);
            if ($rolled === []) {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateNothingToRollback') . "\n";
            } else {
                echo \Oikaze\Base\I18N::translate('cli', 'migrateRolledBack', ['versions' => implode(', ', $rolled)]) . "\n";
            }

            return 0;
        }

        $applied = $migrator->up($upLimit);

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

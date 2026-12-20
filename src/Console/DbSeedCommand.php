<?php

declare(strict_types=1);

namespace Oikaze\Console;

/**
 * `db/seed`: runs app/seeds/DatabaseSeeder.php (or --class=...).
 */
final class DbSeedCommand extends Command
{
    public function name(): string
    {
        return 'db/seed';
    }

    public function describe(): string
    {
        return 'Run database seeders (`--path=app/seeds --class=DatabaseSeeder`; DB from .env OIKAZE_DB_DSN or --config=)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--path=DIR' => 'seed directory (default: app/seeds)',
            '--class=NAME' => 'seeder class inside the seed directory (default: DatabaseSeeder)',
            '--config=FILE' => 'database config (falls back to OIKAZE_DB_DSN)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $path = $this->optValue($args, 'path', 'app/seeds') ?? 'app/seeds';
        $className = (string) ($this->optValue($args, 'class', 'DatabaseSeeder') ?? 'DatabaseSeeder');
        $file = rtrim($path, '/') . '/' . $className . '.php';

        if (!is_file($file)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbSeedFileMissing', ['file' => $file]) . "\n");

            return 1;
        }

        $before = get_declared_classes();
        foreach (glob(rtrim($path, '/') . '/*.php') ?: [] as $seedFile) {
            require_once $seedFile;
        }
        $candidates = array_values(array_diff(get_declared_classes(), $before));
        $seederCandidates = array_values(array_filter(
            $candidates,
            static fn (string $candidate): bool => is_subclass_of($candidate, \Oikaze\Db\Seeder::class),
        ));
        // 監査修正: --class 指定があればそのクラスを優先(同ディレクトリに複数の
        // seeder があっても別クラスが走ってしまう事故を防ぐ)
        $class = null;
        if (in_array($className, $seederCandidates, true)) {
            $class = $className;
        } elseif ($seederCandidates !== []) {
            $class = $seederCandidates[0];
        }
        if ($class === null) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbSeedClassMissing', ['class' => $className]) . "\n");

            return 1;
        }

        if (!is_subclass_of($class, \Oikaze\Db\Seeder::class)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbSeedNotSeeder', ['class' => $className]) . "\n");

            return 1;
        }

        $connection = $this->connectionFromArgs($args);
        /** @var \Oikaze\Db\Seeder $seeder */
        $seeder = new $class($connection);
        $seeder->run();
        echo \Oikaze\Base\I18N::translate('cli', 'dbSeedDone', ['seeder' => $className]) . "\n";

        return 0;
    }
}

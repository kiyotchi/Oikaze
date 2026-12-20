<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Connection;

/** `db/create` / `db/drop`: database-level helpers. */
final class DbCreateCommand extends Command
{
    public function name(): string
    {
        return 'db/create';
    }

    public function describe(): string
    {
        return 'Create the (SQLite/MySQL) database (`--config=...`; defaults to OIKAZE_DB_DSN in .env)';
    }

    public function run(array $args = []): int
    {
        return self::createDatabase($this->connectionFromArgs($args));
    }

    public static function createDatabase(Connection $connection): int
    {
        $dsn = $connection->dsn;

        if (str_starts_with($dsn, 'sqlite:')) {
            $file = substr($dsn, \strlen('sqlite:'));
            $dir = dirname($file);
            if (!is_dir($dir) && $dir !== '' && $dir !== '.' && !@mkdir($dir, 0777, true)) {
                fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbCannotCreateDir', ['dir' => $dir]) . "\n");

                return 1;
            }
            new \PDO($dsn);
            echo \Oikaze\Base\I18N::translate('cli', 'dbSqliteReady', ['file' => $file]) . "\n";

            return 0;
        }

        if (str_starts_with($dsn, 'mysql:')) {
            preg_match('/dbname=([^;&]+)/i', $dsn, $matches);
            $dbname = $matches[1] ?? null;
            if ($dbname === null) {
                fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbMissingDbname') . "\n");

                return 2;
            }
            $serverDsn = 'mysql:host=' . (preg_match('/host=([^;&]+)/i', $dsn, $h) ? $h[1] : '127.0.0.1');
            $pdo = new \PDO($serverDsn, $connection->username, $connection->password);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . \str_replace('`', '', $dbname)
                . '` CHARACTER SET ' . ($connection->charset ?: 'utf8mb4'));
            echo \Oikaze\Base\I18N::translate('cli', 'dbMysqlReady', ['dbname' => $dbname]) . "\n";

            return 0;
        }

        fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbUnsupportedDriver') . "\n");

        return 1;
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Connection;

/** `db/drop`: removes the database (SQLite file / MySQL database). */
final class DbDropCommand extends Command
{
    public function name(): string
    {
        return 'db/drop';
    }

    public function describe(): string
    {
        return 'Drop the (SQLite/MySQL) database (`[--confirm]`; DB from .env or --config=)';
    }

    public function run(array $args = []): int
    {
        if (!$this->hasFlag($args, '--confirm', '-y')) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbDropConfirmRequired') . "\n");

            return 2;
        }

        $connection = $this->connectionFromArgs($args);
        $dsn = $connection->dsn;

        if (str_starts_with($dsn, 'sqlite:')) {
            $file = substr($dsn, \strlen('sqlite:'));
            if (@unlink($file)) {
                echo \Oikaze\Base\I18N::translate('cli', 'dbSqliteRemoved', ['file' => $file]) . "\n";

                return 0;
            }
            fwrite(\STDERR, is_file($file)
                ? \Oikaze\Base\I18N::translate('cli', 'dbCouldNotRemove', ['file' => $file]) . "\n"
                : \Oikaze\Base\I18N::translate('cli', 'dbFileNotExist', ['file' => $file]) . "\n");

            return 1;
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
            $pdo->exec('DROP DATABASE IF EXISTS `' . \str_replace('`', '', $dbname) . '`');
            echo \Oikaze\Base\I18N::translate('cli', 'dbMysqlDropped', ['dbname' => $dbname]) . "\n";

            return 0;
        }

        fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbUnsupportedDriver') . "\n");

        return 1;
    }
}

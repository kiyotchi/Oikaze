<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Connection;

/**
 * `user/create`: creates a login user in the `users` table
 * (name / email / password_hash / auth_key / created_at columns).
 */
final class UserCreateCommand extends Command
{
    public function name(): string
    {
        return 'user/create';
    }

    public function describe(): string
    {
        return 'Create a login user (`--name=... --email=... --password=...`; DB from .env or --config=)';
    }

    public function run(array $args = []): int
    {
        $name = $this->optValue($args, 'name');
        $email = $this->optValue($args, 'email');
        $password = $this->optValue($args, 'password');

        if ($name === null || $email === null || $password === null) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'userArgsRequired') . "\n");

            return 2;
        }

        $connection = $this->connectionFromArgs($args);

        if (!$this->tableExists($connection, 'users')) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'userTableMissing') . "\n");

            return 1;
        }

        $existing = $connection->createCommand()
            ->setSql('SELECT COUNT(*) FROM ' . $connection->quoteTableName('users') . ' WHERE email = :email')
            ->bindValues(['email' => $email])
            ->queryScalar();

        if ((int) $existing > 0) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'userEmailExists', ['email' => $email]) . "\n");

            return 1;
        }

        $connection->createCommand()
            ->setSql('INSERT INTO ' . $connection->quoteTableName('users')
                . ' (name, email, password_hash, auth_key, created_at)'
                . ' VALUES (:name, :email, :hash, :key, :created)')
            ->bindValues([
                'name' => $name,
                'email' => $email,
                'hash' => password_hash($password, \PASSWORD_DEFAULT),
                'key' => bin2hex(random_bytes(32)),
                'created' => date('Y-m-d H:i:s'),
            ])
            ->execute();

        echo \Oikaze\Base\I18N::translate('cli', 'userCreated', ['name' => $name, 'email' => $email]) . "\n";

        return 0;
    }

    private function tableExists(Connection $connection, string $table): bool
    {
        try {
            return in_array($table, $connection->getSchema()->getTableNames(), true);
        } catch (\Throwable) {
            return false;
        }
    }
}

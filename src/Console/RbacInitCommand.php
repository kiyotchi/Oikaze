<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Auth\Rbac\DbAuthManager;

/** `rbac/init`: creates the RBAC tables (M20). */
final class RbacInitCommand extends Command
{
    public function name(): string
    {
        return 'rbac/init';
    }

    public function describe(): string
    {
        return 'Create RBAC tables (auth_item / auth_item_child / auth_assignment; DB from .env or --config=)';
    }

    public function run(array $args = []): int
    {
        $connection = $this->connectionFromArgs($args);
        $created = DbAuthManager::createTables($connection);

        if ($created === []) {
            echo \Oikaze\Base\I18N::translate('cli', 'rbacAlreadyInitialized') . "\n";

            return 0;
        }

        echo \Oikaze\Base\I18N::translate('cli', 'rbacInitialized', ['tables' => implode(', ', $created)]) . "\n";

        return 0;
    }
}
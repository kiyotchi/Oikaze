<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Auth\Rbac\DbAuthManager;

/**
 * `rbac/grant`: grants a permission/role item to a role or user (M86).
 *
 *     rbac/grant soyokaze --role=guest   # guest ロールに付与(全員)。不足するロール/権限は作成
 *     rbac/grant post.edit --user=1      # ユーザー ID に直接 assign
 */
final class RbacGrantCommand extends Command
{
    public function name(): string
    {
        return 'rbac/grant';
    }

    public function describe(): string
    {
        return 'Grant a permission/role to a role or user (`rbac/grant <item> --role=name|--user=id`; missing role/item is created)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--role=NAME' => 'target role name (created when missing; role → item hierarchy)',
            '--user=ID' => 'target user id (assigned directly to the user)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $item = $this->positionals($args)[0] ?? '';
        $role = $this->optValue($args, 'role');
        $user = $this->optValue($args, 'user');

        if ($item === '' || ($role === null) === ($user === null)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'rbacGrantUsage') . "\n");

            return 2;
        }

        $connection = $this->connectionFromArgs($args);
        $rbac = new DbAuthManager($connection);

        if ($role !== null) {
            if (!$rbac->hasRole($role)) {
                $rbac->addRole($role);
            }
            if (!$rbac->hasPermission($item) && !$rbac->hasRole($item)) {
                $rbac->addPermission($item);
            }
            $rbac->addChild($role, $item);
            echo \Oikaze\Base\I18N::translate('cli', 'rbacGrantedRole', ['role' => $role, 'item' => $item]) . "\n";
        } else {
            \assert(\is_string($user) && $user !== '');
            if (!$rbac->hasPermission($item) && !$rbac->hasRole($item)) {
                $rbac->addPermission($item);
            }
            $rbac->assign($item, $user);
            echo \Oikaze\Base\I18N::translate('cli', 'rbacGrantedUser', ['user' => $user, 'item' => $item]) . "\n";
        }

        return 0;
    }
}

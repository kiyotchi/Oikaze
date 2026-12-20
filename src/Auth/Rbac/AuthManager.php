<?php

declare(strict_types=1);

namespace Oikaze\Auth\Rbac;

/**
 * RBAC authorization manager interface (M20).
 *
 * Items are roles or permissions; `addChild()` builds a hierarchy
 * (role → role / role → permission / permission → permission) and
 * `assign()` grants an item to a user id. Guest checks use the special
 * user id 'guest' (and automatically consider a role named 'guest').
 */
interface AuthManager
{
    public function addRole(string $name, ?string $description = null): void;

    public function addPermission(string $name, ?string $description = null): void;

    public function removeRole(string $name): void;

    public function removePermission(string $name): void;

    public function hasRole(string $name): bool;

    public function hasPermission(string $name): bool;

    public function addChild(string $parent, string $child): void;

    public function removeChild(string $parent, string $child): void;

    public function assign(int|string $roleOrPermission, int|string $userId): void;

    public function revoke(int|string $roleOrPermission, int|string $userId): void;

    /**
     * @return list<string> role names granted to the user (including inherited roles)
     */
    public function getRolesByUser(int|string $userId): array;

    /**
     * @return list<string> permission names granted to the user (through roles/children)
     */
    public function getPermissionsByUser(int|string $userId): array;

    /**
     * @param array<string, mixed> $params reserved for future rule callbacks
     */
    public function can(int|string $userId, string $permission, array $params = []): bool;
}

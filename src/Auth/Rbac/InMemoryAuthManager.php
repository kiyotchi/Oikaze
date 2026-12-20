<?php

declare(strict_types=1);

namespace Oikaze\Auth\Rbac;

use Oikaze\Base\InvalidConfigException;

/**
 * In-memory RBAC manager (tests / small static applications).
 */
final class InMemoryAuthManager implements AuthManager
{
    /** @var array<string, string> name => role|permission */
    private array $items = [];

    /** @var array<string, list<string>> parent => children */
    private array $children = [];

    /** @var array<string, list<string>> (string) userId => item names */
    private array $assignments = [];

    public function addRole(string $name, ?string $description = null): void
    {
        $this->addItem($name, 'role');
    }

    public function addPermission(string $name, ?string $description = null): void
    {
        $this->addItem($name, 'permission');
    }

    private function addItem(string $name, string $type): void
    {
        if (isset($this->items[$name]) && $this->items[$name] !== $type) {
            throw new InvalidConfigException("RBAC item \"$name\" already exists as a {$this->items[$name]}.");
        }
        $this->items[$name] = $type;
    }

    public function removeRole(string $name): void
    {
        $this->removeItem($name);
    }

    public function removePermission(string $name): void
    {
        $this->removeItem($name);
    }

    private function removeItem(string $name): void
    {
        if (!isset($this->items[$name])) {
            return;
        }
        unset($this->items[$name]);
        unset($this->children[$name]);
        foreach ($this->children as $parent => $list) {
            $this->children[$parent] = array_values(array_filter(
                $list,
                static fn (string $child): bool => $child !== $name,
            ));
        }
        foreach ($this->assignments as $userId => $list) {
            $this->assignments[$userId] = array_values(array_filter(
                $list,
                static fn (string $item): bool => $item !== $name,
            ));
        }
    }

    public function hasRole(string $name): bool
    {
        return ($this->items[$name] ?? null) === 'role';
    }

    public function hasPermission(string $name): bool
    {
        return ($this->items[$name] ?? null) === 'permission';
    }

    public function addChild(string $parent, string $child): void
    {
        if (!isset($this->items[$parent])) {
            throw new InvalidConfigException("RBAC item \"$parent\" does not exist.");
        }
        if (!isset($this->items[$child])) {
            throw new InvalidConfigException("RBAC item \"$child\" does not exist.");
        }
        if (RbacHelper::wouldCreateCycle($this->children, $parent, $child)) {
            throw new InvalidConfigException("Adding \"$parent\" -> \"$child\" would create an RBAC cycle.");
        }
        $list = $this->children[$parent] ?? [];
        if (!in_array($child, $list, true)) {
            $list[] = $child;
        }
        $this->children[$parent] = $list;
    }

    public function removeChild(string $parent, string $child): void
    {
        if (!isset($this->children[$parent])) {
            return;
        }
        $this->children[$parent] = array_values(array_filter(
            $this->children[$parent],
            static fn (string $item): bool => $item !== $child,
        ));
    }

    public function assign(int|string $roleOrPermission, int|string $userId): void
    {
        $item = (string) $roleOrPermission;
        if (!isset($this->items[$item])) {
            throw new InvalidConfigException("RBAC item \"$item\" does not exist.");
        }
        $userKey = (string) $userId;
        $list = $this->assignments[$userKey] ?? [];
        if (!in_array($item, $list, true)) {
            $list[] = $item;
        }
        $this->assignments[$userKey] = $list;
    }

    public function revoke(int|string $roleOrPermission, int|string $userId): void
    {
        $userKey = (string) $userId;
        if (!isset($this->assignments[$userKey])) {
            return;
        }
        $item = (string) $roleOrPermission;
        $this->assignments[$userKey] = array_values(array_filter(
            $this->assignments[$userKey],
            static fn (string $assigned): bool => $assigned !== $item,
        ));
    }

    public function getRolesByUser(int|string $userId): array
    {
        $reachable = $this->reachableForUser($userId);
        $roles = [];
        foreach ($reachable as $name => $type) {
            if ($type === 'role') {
                $roles[] = $name;
            }
        }

        return $roles;
    }

    public function getPermissionsByUser(int|string $userId): array
    {
        $reachable = $this->reachableForUser($userId);
        $permissions = [];
        foreach ($reachable as $name => $type) {
            if ($type === 'permission') {
                $permissions[] = $name;
            }
        }

        return $permissions;
    }

    public function can(int|string $userId, string $permission, array $params = []): bool
    {
        return in_array($permission, $this->getPermissionsByUser($userId), true);
    }

    /**
     * @return array<string, string> reachable item name => type
     */
    private function reachableForUser(int|string $userId): array
    {
        $userKey = (string) $userId;
        $starts = $this->assignments[$userKey] ?? [];
        if ($userKey === 'guest' && ($this->items['guest'] ?? null) === 'role') {
            $starts[] = 'guest';
        }

        return RbacHelper::reachable($starts, $this->children, $this->items);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Auth\Rbac;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\Column;
use Oikaze\Db\Connection;
use Oikaze\Db\SchemaBuilder;

/**
 * Database-backed RBAC manager (M20).
 *
 * Tables (created by {@see DbAuthManager::createTables()} / `bin/oikaze rbac/init`):
 *   auth_item       (name PK, type = role|permission, description, created_at, updated_at)
 *   auth_item_child (parent, child)
 *   auth_assignment (item_name, user_id, created_at)
 */
final class DbAuthManager implements AuthManager
{
    public function __construct(
        private readonly Connection $connection,
        public string $itemTable = 'auth_item',
        public string $childTable = 'auth_item_child',
        public string $assignmentTable = 'auth_assignment',
    ) {
    }

    /**
     * Creates missing RBAC tables and returns the names of created tables.
     *
     * @return list<string> created table names
     */
    public static function createTables(Connection $connection): array
    {
        $existing = $connection->getSchema()->getTableNames();
        $builder = new SchemaBuilder($connection);
        $created = [];

        if (!in_array('auth_item', $existing, true)) {
            $builder->createTable('auth_item', [
                'name' => new Column('pk-string'),
                'type' => (new Column('string', 16))->notNull(),
                'description' => new Column('text'),
                'created_at' => new Column('integer'),
                'updated_at' => new Column('integer'),
            ]);
            $created[] = 'auth_item';
        }

        if (!in_array('auth_item_child', $existing, true)) {
            $builder->createTable('auth_item_child', [
                'parent' => (new Column('string', 180))->notNull(),
                'child' => (new Column('string', 180))->notNull(),
            ]);
            $builder->createIndex('uk_auth_item_child', 'auth_item_child', ['parent', 'child'], unique: true);
            $created[] = 'auth_item_child';
        }

        if (!in_array('auth_assignment', $existing, true)) {
            $builder->createTable('auth_assignment', [
                'item_name' => (new Column('string', 180))->notNull(),
                'user_id' => (new Column('string', 64))->notNull(),
                'created_at' => new Column('integer'),
            ]);
            $builder->createIndex('uk_auth_assignment', 'auth_assignment', ['item_name', 'user_id'], unique: true);
            $created[] = 'auth_assignment';
        }

        return $created;
    }

    public function addRole(string $name, ?string $description = null): void
    {
        $this->upsertItem($name, 'role', $description);
    }

    public function addPermission(string $name, ?string $description = null): void
    {
        $this->upsertItem($name, 'permission', $description);
    }

    public function removeRole(string $name): void
    {
        $this->deleteItem($name);
    }

    public function removePermission(string $name): void
    {
        $this->deleteItem($name);
    }

    public function hasRole(string $name): bool
    {
        return $this->getItemType($name) === 'role';
    }

    public function hasPermission(string $name): bool
    {
        return $this->getItemType($name) === 'permission';
    }

    public function addChild(string $parent, string $child): void
    {
        $parentType = $this->getItemType($parent);
        if ($parentType === null) {
            throw new InvalidConfigException("RBAC item \"$parent\" does not exist.");
        }
        $childType = $this->getItemType($child);
        if ($childType === null) {
            throw new InvalidConfigException("RBAC item \"$child\" does not exist.");
        }

        $graph = $this->loadChildren();
        if (RbacHelper::wouldCreateCycle($graph, $parent, $child)) {
            throw new InvalidConfigException("Adding \"$parent\" -> \"$child\" would create an RBAC cycle.");
        }

        if ($this->childExists($parent, $child)) {
            return;
        }
        $this->connection->createCommand()
            ->setSql(
                'INSERT INTO ' . $this->connection->quoteTableName($this->childTable)
                . ' (' . $this->quote('parent') . ', ' . $this->quote('child') . ') VALUES (:parent, :child)',
            )
            ->bindValues(['parent' => $parent, 'child' => $child])
            ->execute();
    }

    public function removeChild(string $parent, string $child): void
    {
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->childTable)
                . ' WHERE ' . $this->quote('parent') . ' = :parent AND ' . $this->quote('child') . ' = :child',
            )
            ->bindValues(['parent' => $parent, 'child' => $child])
            ->execute();
    }

    public function assign(int|string $roleOrPermission, int|string $userId): void
    {
        $item = (string) $roleOrPermission;
        if ($this->getItemType($item) === null) {
            throw new InvalidConfigException("RBAC item \"$item\" does not exist.");
        }
        $userKey = (string) $userId;

        $exists = $this->connection->createCommand()
            ->setSql(
                'SELECT COUNT(*) FROM ' . $this->connection->quoteTableName($this->assignmentTable)
                . ' WHERE ' . $this->quote('item_name') . ' = :item AND ' . $this->quote('user_id') . ' = :user',
            )
            ->bindValues(['item' => $item, 'user' => $userKey])
            ->queryScalar();
        if ((int) $exists > 0) {
            return;
        }

        $this->connection->createCommand()
            ->setSql(
                'INSERT INTO ' . $this->connection->quoteTableName($this->assignmentTable)
                . ' (' . $this->quote('item_name') . ', ' . $this->quote('user_id') . ', '
                . $this->quote('created_at') . ') VALUES (:item, :user, :created)',
            )
            ->bindValues(['item' => $item, 'user' => $userKey, 'created' => time()])
            ->execute();
    }

    public function revoke(int|string $roleOrPermission, int|string $userId): void
    {
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->assignmentTable)
                . ' WHERE ' . $this->quote('item_name') . ' = :item AND ' . $this->quote('user_id') . ' = :user',
            )
            ->bindValues(['item' => (string) $roleOrPermission, 'user' => (string) $userId])
            ->execute();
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

    // ---- internals ---------------------------------------------------------

    private function upsertItem(string $name, string $type, ?string $description): void
    {
        $existingType = $this->getItemType($name);
        $now = time();
        if ($existingType !== null) {
            if ($existingType !== $type) {
                throw new InvalidConfigException("RBAC item \"$name\" already exists as a {$existingType}.");
            }
            $this->connection->createCommand()
                ->setSql(
                    'UPDATE ' . $this->connection->quoteTableName($this->itemTable)
                    . ' SET ' . $this->quote('description') . ' = :description, '
                    . $this->quote('updated_at') . ' = :updated WHERE ' . $this->quote('name') . ' = :name',
                )
                ->bindValues(['description' => $description, 'updated' => $now, 'name' => $name])
                ->execute();

            return;
        }

        $this->connection->createCommand()
            ->setSql(
                'INSERT INTO ' . $this->connection->quoteTableName($this->itemTable)
                . ' (' . $this->quote('name') . ', ' . $this->quote('type') . ', '
                . $this->quote('description') . ', ' . $this->quote('created_at') . ', '
                . $this->quote('updated_at') . ') VALUES (:name, :type, :description, :created, :updated)',
            )
            ->bindValues([
                'name' => $name,
                'type' => $type,
                'description' => $description,
                'created' => $now,
                'updated' => $now,
            ])
            ->execute();
    }

    private function deleteItem(string $name): void
    {
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->childTable)
                . ' WHERE ' . $this->quote('parent') . ' = :name OR ' . $this->quote('child') . ' = :name',
            )
            ->bindValues(['name' => $name])
            ->execute();
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->assignmentTable)
                . ' WHERE ' . $this->quote('item_name') . ' = :name',
            )
            ->bindValues(['name' => $name])
            ->execute();
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->itemTable)
                . ' WHERE ' . $this->quote('name') . ' = :name',
            )
            ->bindValues(['name' => $name])
            ->execute();
    }

    private function getItemType(string $name): ?string
    {
        $row = $this->connection->createCommand()
            ->setSql(
                'SELECT ' . $this->quote('type') . ' FROM ' . $this->connection->quoteTableName($this->itemTable)
                . ' WHERE ' . $this->quote('name') . ' = :name',
            )
            ->bindValues(['name' => $name])
            ->queryOne();

        return $row === null || !isset($row['type']) ? null : (string) $row['type'];
    }

    private function childExists(string $parent, string $child): bool
    {
        $count = $this->connection->createCommand()
            ->setSql(
                'SELECT COUNT(*) FROM ' . $this->connection->quoteTableName($this->childTable)
                . ' WHERE ' . $this->quote('parent') . ' = :parent AND ' . $this->quote('child') . ' = :child',
            )
            ->bindValues(['parent' => $parent, 'child' => $child])
            ->queryScalar();

        return (int) $count > 0;
    }

    /**
     * @return array<string, list<string>>
     */
    private function loadChildren(): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(
                'SELECT ' . $this->quote('parent') . ', ' . $this->quote('child')
                . ' FROM ' . $this->connection->quoteTableName($this->childTable),
            )
            ->queryAll();
        $children = [];
        foreach ($rows as $row) {
            $parent = (string) ($row['parent'] ?? '');
            $child = (string) ($row['child'] ?? '');
            if ($parent !== '' && $child !== '') {
                $children[$parent][] = $child;
            }
        }

        return $children;
    }

    /**
     * @return array<string, string> item name => type
     */
    private function loadItems(): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(
                'SELECT ' . $this->quote('name') . ', ' . $this->quote('type')
                . ' FROM ' . $this->connection->quoteTableName($this->itemTable),
            )
            ->queryAll();
        $items = [];
        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?? '');
            if ($name !== '') {
                $items[$name] = (string) ($row['type'] ?? '');
            }
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    private function assignedItems(int|string $userId): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(
                'SELECT ' . $this->quote('item_name') . ' FROM ' . $this->connection->quoteTableName($this->assignmentTable)
                . ' WHERE ' . $this->quote('user_id') . ' = :user',
            )
            ->bindValues(['user' => (string) $userId])
            ->queryColumn();

        return array_map(static fn (mixed $v): string => (string) $v, $rows);
    }

    /**
     * @return array<string, string> reachable item name => type
     */
    private function reachableForUser(int|string $userId): array
    {
        $items = $this->loadItems();
        $starts = $this->assignedItems($userId);
        if ((string) $userId === 'guest' && ($items['guest'] ?? null) === 'role') {
            $starts[] = 'guest';
        }

        return RbacHelper::reachable($starts, $this->loadChildren(), $items);
    }

    private function quote(string $column): string
    {
        return $this->connection->quoteColumnName($column);
    }
}

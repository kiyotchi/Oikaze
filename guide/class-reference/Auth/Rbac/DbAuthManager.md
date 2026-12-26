# class Oikaze\Auth\Rbac\DbAuthManager

Database-backed RBAC manager (M20)

```php
DbAuthManager implements AuthManager
```

```php
namespace Oikaze\Auth\Rbac;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$assignmentTable: string` |  |
| `$childTable: string` |  |
| `$itemTable: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $itemTable = 'auth_item', string $childTable = 'auth_item_child', string $assignmentTable = 'auth_assignment')` | — |
| `->addChild(string $parent, string $child) : void` | — |
| `->addPermission(string $name, ?string $description = null) : void` | — |
| `->addRole(string $name, ?string $description = null) : void` | — |
| `->assign(string|int $roleOrPermission, string|int $userId) : void` | — |
| `->can(string|int $userId, string $permission, array $params = …) : bool` | — |
| `DbAuthManager::createTables(Oikaze\Db\Connection $connection) : array` | Creates missing RBAC tables and returns the names of created tables |
| `->getPermissionsByUser(string|int $userId) : array` | — |
| `->getRolesByUser(string|int $userId) : array` | — |
| `->hasPermission(string $name) : bool` | — |
| `->hasRole(string $name) : bool` | — |
| `->removeChild(string $parent, string $child) : void` | — |
| `->removePermission(string $name) : void` | — |
| `->removeRole(string $name) : void` | — |
| `->revoke(string|int $roleOrPermission, string|int $userId) : void` | — |

# interface Oikaze\Auth\Rbac\AuthManager

RBAC authorization manager interface (M20)

```php
AuthManager
```

```php
namespace Oikaze\Auth\Rbac;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->addChild(string $parent, string $child) : void` | — |
| `->addPermission(string $name, ?string $description = null) : void` | — |
| `->addRole(string $name, ?string $description = null) : void` | — |
| `->assign(string|int $roleOrPermission, string|int $userId) : void` | ユーザーにロール/権限を割り当てる(M20) |
| `->can(string|int $userId, string $permission, array $params = …) : bool` | ユーザーの権限チェックを評価する(M20) |
| `->getPermissionsByUser(string|int $userId) : array` | — |
| `->getRolesByUser(string|int $userId) : array` | — |
| `->hasPermission(string $name) : bool` | — |
| `->hasRole(string $name) : bool` | — |
| `->removeChild(string $parent, string $child) : void` | — |
| `->removePermission(string $name) : void` | — |
| `->removeRole(string $name) : void` | — |
| `->revoke(string|int $roleOrPermission, string|int $userId) : void` | — |

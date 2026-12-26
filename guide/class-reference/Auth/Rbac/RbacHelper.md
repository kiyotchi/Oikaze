# class Oikaze\Auth\Rbac\RbacHelper

Shared graph traversal / cycle detection for RBAC managers

```php
RbacHelper
```

```php
namespace Oikaze\Auth\Rbac;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `RbacHelper::reachable(array $starts, array $children, array $items) : array` | Collects all items reachable from $starts (BFS, cycle-safe) |
| `RbacHelper::wouldCreateCycle(array $children, string $parent, string $child) : bool` | Whether adding $parent -> $child would create a cycle |

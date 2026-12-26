# trait Oikaze\Db\SoftDeletes

Soft deletes (M43). Attach to an ActiveRecord whose table has a `deleted_at` (integer timestamp) column:

```php
SoftDeletes
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->delete() : bool` | Soft delete: stamp the column and persist (bulk-safe, no full save()) |
| `SoftDeletes::find() : Oikaze\Db\ActiveQuery` | Marks find()/findOne()/findAll()/count() queries with the scope |
| `->forceDelete() : bool` | Physical DELETE regardless of the soft-delete column |
| `->restore() : bool` | Clears the soft-delete marker and persists |
| `SoftDeletes::softDeleteColumn() : ?string` | Column holding the soft-delete timestamp |
| `->trashed() : bool` | — |

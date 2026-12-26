# class Oikaze\Di\Container

PSR-11 compatible dependency injection container

```php
Container implements ContainerInterface
```

```php
namespace Oikaze\Di;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $definitions = …)` | — |
| `->create(string $class, array $params = …) : object` | Creates a fresh instance, resolving constructor dependencies from the container |
| `->get(string $id) : mixed` | 定義からインスタンスを取得(引数推論付き) |
| `->has(string $id) : bool` | コンテナに解決可能な定義があるか(継承あり) |
| `->hasDefinition(string $id) : bool` | Whether a definition/instance was explicitly registered (unlike has(), this does not fall back to class_exists() autowiring) |
| `->set(string $id, mixed $definition) : void` | 定義(配列/class/インスタンス)を登録する |

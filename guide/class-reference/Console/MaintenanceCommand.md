# command Oikaze\Console\MaintenanceCommand

`down`: puts the application into maintenance mode by writing the `runtime/down` file consumed by MaintenanceModeMiddleware (M44)

```php
MaintenanceCommand extends Command
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->describe() : string` | — |
| `->name() : string` | — |
| `->options() : array` | — |
| `->run(array $args = …) : int` | — |

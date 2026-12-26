# command Oikaze\Console\NewCommand

`new <path>`: generates a production-shaped application skeleton:

```php
NewCommand extends Command
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->describe() : string` | — |
| `->name() : string` | — |
| `->run(array $args = …) : int` | アプリ雛形を生成(--spa/--module 対応)(M8/M34) |

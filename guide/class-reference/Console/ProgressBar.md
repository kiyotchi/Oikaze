# class Oikaze\Console\ProgressBar

Simple text progress bar (M28):

```php
ProgressBar
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct($stream, int $total = 0)` | — |
| `->advance(int $step = 1) : void` | — |
| `->complete() : bool` | — |
| `->finish() : void` | — |
| `->message(string $text) : void` | Appends a label shown next to the counter (e.g. the current item name) |
| `->setCurrent(int $current) : void` | — |
| `->start() : void` | — |

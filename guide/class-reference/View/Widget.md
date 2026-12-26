# abstract class Oikaze\View\Widget

```php
Widget
```

```php
namespace Oikaze\View;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$options: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $options = …)` | — |
| `Widget::begin(array $options = …) : self` | Starts capturing output for a widget; returns the widget instance |
| `Widget::end() : string` | Stops capturing and returns the captured content (echoed by the caller) |
| `->init() : void` | — |
| `->render() : string` | — |
| `->run() : string` | — |

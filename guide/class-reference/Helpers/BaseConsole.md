# class Oikaze\Helpers\BaseConsole

Base class for Console (M69), Yii2 `BaseConsole` style: ANSI colors and interactive prompts for CLI commands

```php
BaseConsole
```

```php
namespace Oikaze\Helpers;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const BG_GREEN` |  |
| `const BG_RED` |  |
| `const BG_YELLOW` |  |
| `const BOLD` |  |
| `const FG_BLACK` | Foreground color format options (Yii2-style) |
| `const FG_BLUE` |  |
| `const FG_CYAN` |  |
| `const FG_GREEN` |  |
| `const FG_MAGENTA` |  |
| `const FG_RED` |  |
| `const FG_YELLOW` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `BaseConsole::resetStreams() : void` | Resets streams to the real standard handles |
| `BaseConsole::setStreams($stdin, $stdout, $stderr) : void` | Replaces the interactive streams (tests); `null` clears an injected stream so the real standard handle is used again |

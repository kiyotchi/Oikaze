# class Oikaze\Helpers\Console

Console (M69), Yii2 `yii\helpers\Console` style: ANSI colors and interactive prompts for CLI commands

```php
Console extends BaseConsole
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

| `Console::ansiFormat(string $string, array $format = …) : string` | 文字列に ANSI 色コードを適用(M69) |
| `Console::beginAnsiFormat(array $format) : string` | Returns the escape sequence that starts the given ANSI format |
| `Console::confirm(string $text, bool $default = false) : bool` | y/n 対話(空入力で既定値)(M69) |
| `Console::endAnsiFormat() : string` | Returns the escape sequence that resets ANSI formatting |
| `Console::error(string $string) : void` | stderr に出力(M69) |
| `Console::input() : string` | Reads one trimmed line from stdin (empty when unavailable) |
| `Console::output(string $string, bool $newline = true) : void` | stdout に出力(ストリーム差し替え可)(M69) |
| `Console::prompt(string $text, ?string $default = null) : ?string` | テキスト入力プロンプト(空入力で既定値)(M69) |
| `Console::select(string $prompt, array $options, string|int|null $default = null) : string|int|null` | キー選択プロンプト(無効入力で既定値)(M69) |

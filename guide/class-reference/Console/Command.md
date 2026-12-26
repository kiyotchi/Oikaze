# abstract class Oikaze\Console\Command

Base class for console commands

```php
Command
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->ask(string $question, ?string $default = null) : ?string` | テキスト入力プロンプト(非対話時は既定値)(M28) |
| `->choice(string $question, array $options, int $defaultIndex = 0) : string` | 番号選択プロンプト(非対話時は既定値)(M28) |
| `->confirm(string $question, bool $default = false) : bool` | y/N 対話プロンプト(非対話時は既定値)(M28) |
| `->describe() : string` | one-line description, shown by `list` and `--help` |
| `->error(string $message) : void` | — |
| `Command::formatTable(array $rows, ?array $headers = null) : string` | — |
| `->info(string $message) : void` | — |
| `->name() : string` | command name, e.g. "queue/listen" |
| `->options() : array` | --help に表示するオプション設明(M28) |
| `->optionsHelp() : string` | Option list rendered by `--help` (`  --address=ADDR   description`) |
| `->progress(int $total = 0) : Oikaze\Console\ProgressBar` | プログレスバーを開始する(M28) |
| `->run(array $args) : int` | コマンド本体(exit 0/1/2 規約) |
| `->table(array $rows, ?array $headers = null) : void` | 配列を等幅の表として出力する(M28) |
| `->warn(string $message) : void` | — |

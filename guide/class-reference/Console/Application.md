# class Oikaze\Console\Application

Minimal console application: resolves a command name to a command class and runs it. Exit codes: 0 = ok, 1 = general failure, 2 = usage error

```php
Application
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $commands = …, ?string $title = null, ?string $envPath = '.env')` | Web アプリを構成(config: viewPath / middlewares / components / spa / maintenance / debug) |
| `->run(array $argv) : int` | PSR-7 リクエストを処理してレスポンスを出力する(CLI の入口) |

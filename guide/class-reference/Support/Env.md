# class Oikaze\Support\Env

Minimal .env loader (phpdotenv-compatible subset)

```php
Env
```

```php
namespace Oikaze\Support;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Env::boolean(string $key, bool $default = false) : bool` | Reads an environment variable as a strict boolean ("1", "true", "on", "yes" — exact, no substring matching; missing value falls back to $default) |
| `Env::get(string $key, ?string $default = null) : ?string` | .env 値を取得(環境変数優先) |
| `Env::has(string $key) : bool` | — |
| `Env::load(string $path = '.env', bool $immutable = true) : int` | .env を読み込む(export/ネスト/コメント対応) |
| `Env::loadedValues() : array` | Values that this file made effective (for diagnostics/tests) |
| `Env::parse(string $content) : array` | — |
| `Env::reset() : void` | Removes every variable this load introduced (tests) |

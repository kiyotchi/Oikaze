# class Oikaze\Soyokaze\MakeGenerator

`soyokaze seed|job|middleware|command`: small class skeletons (M40, DB-less)

```php
MakeGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $type, array $options = …) : array` | seed/job/middleware/command 雛形を生成(M40) |

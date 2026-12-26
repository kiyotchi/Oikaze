# class Oikaze\Base\Inflector

Inflector: case conversions and URL segment naming utilities

```php
Inflector
```

```php
namespace Oikaze\Base;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Inflector::camel2id(string $name, string $separator = '-') : string` | camelCase を dash-case に変換する |
| `Inflector::id2Pascal(string $name, string $separator = '-') : string` | id(dash-case)を PascalCase に変換する |
| `Inflector::id2camel(string $name, string $separator = '-') : string` | kebab-case -> camelCase: "blog-post" -> "blogPost" |
| `Inflector::modelClass(string $tableName) : string` | Schema column name -> class name: "blog_posts" -> "BlogPost" |
| `Inflector::pluralize(string $name) : string` | 英単語の複数形を取得する |
| `Inflector::singularize(string $name) : string` | — |

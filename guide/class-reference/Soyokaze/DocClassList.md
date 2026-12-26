# class Oikaze\Soyokaze\DocClassList

Class reference generator (M50): reflection scan of the Oikaze namespaces under src/, rendered to HTML per namespace through the guide builder. `@internal` on a class or member hides it

```php
DocClassList
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `DocClassList::scanNamespaces(string $srcDir) : array` | Namespace => classes discovered from the src directory tree (one level of subdirectories per namespace segment group; deeper files keep dots out of class names by using their path as the namespace) |
| `DocClassList::write(Oikaze\Support\GuideBuilder $guide, string $outDir, string $srcDir) : int` | クラスリファレンス HTML を生成する(M50) |
| `DocClassList::writeMarkdown(array $namespaces, string $outDir) : void` | M106: class reference の Markdown 版(guide/class-reference/index.md + namespace 毎の .md)。HTML 版と同一内容の行構成。 |

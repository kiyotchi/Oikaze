<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Soyokaze\TemplateLoader;
use Oikaze\Support\GuideBuilder;
use ReflectionClass;

/**
 * Class reference generator (M50): reflection scan of the Oikaze namespaces
 * under src/, rendered to HTML per namespace through the guide builder.
 * `@internal` on a class or member hides it.
 */
final class DocClassList
{
    /** @param string $srcDir framework source root (e.g. src) */
    public static function write(GuideBuilder $guide, string $outDir, string $srcDir): int
    {
        $namespaces = self::scanNamespaces($srcDir);
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }

        $guide->addTocEntry('クラスリファレンス', 'class-reference/index.html');

        $guide->writePage('class-reference/index.html', 'クラスリファレンス', self::indexHtml($namespaces));
        foreach ($namespaces as $name => $entries) {
            \assert(class_exists($name . '\\' . $entries[0]['name'])
                || interface_exists($name . '\\' . $entries[0]['name'])
                || trait_exists($name . '\\' . $entries[0]['name']));
            $guide->writePage(
                'class-reference/' . self::fileBase($name) . '.html',
                self::displayNamespace($name),
                self::namespaceHtml($name, $entries),
            );
        }

        // M106: Markdown 版も併せて出力(GitHub 上から読める参照)
        self::writeMarkdown($namespaces, $outDir);

        return count($namespaces);
    }

    /**
     * M106: class reference の Markdown 版(guide/class-reference/index.md +
     * namespace 毎の .md)。HTML 版と同一内容の行構成。
     *
     * @param array<string, list<array{name: string, kind: string, summary: string}>> $namespaces
     */
    public static function writeMarkdown(array $namespaces, string $outDir): void
    {
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }

        $index = "# クラスリファレンス\n\n"
            . "> 自動生成: `bin/oikaze doc/class-list`(HTML 版は同ディレクトリの .html)\n\n"
            . "| 名前空間 | メンバー |\n|---|---|\n";
        foreach ($namespaces as $name => $entries) {
            $fileBase = self::fileBase((string) $name);
            $index .= '| [' . self::displayNamespace((string) $name) . '](./' . $fileBase . '/index.md) | '
                . \count($entries) . ' |' . "\n";

            $classDir = $outDir . '/' . $fileBase;
            if (!is_dir($classDir)) {
                @mkdir($classDir, 0777, true);
            }

            $nsIndex = '# ' . self::displayNamespace((string) $name) . "\n\n"
                . "> 自動生成: `bin/oikaze doc/class-list`(クラス単位の詳細は各リンク先)\n\n"
                . '| 名前 | 種類 | 概要 |' . "\n|---|---|---|\n";
            foreach ($entries as $entry) {
                $fqName = $name . '\\' . $entry['name'];
                \assert(class_exists($fqName) || interface_exists($fqName) || trait_exists($fqName));
                $reflection = new \ReflectionClass($fqName);
                $summary = (string) $entry['summary'];
                $summaryEsc = str_replace('|', '\\|', $summary);
                $nsIndex .= '| [' . $entry['name'] . '](./' . $entry['name'] . '.md) | '
                    . $entry['kind'] . ' | ' . $summaryEsc . ' |' . "\n";

                // クラス単位の詳細 .md(public メンバー一式・HTML 版と同一の抽出条件)
                $classMd = '# ' . $entry['kind'] . ' ' . $fqName . PHP_EOL . PHP_EOL;
                if ($summary !== '') {
                    $classMd .= $summary . PHP_EOL . PHP_EOL;
                }
                $classMd .= '```php' . PHP_EOL . $reflection->getShortName()
                    . ($reflection->getParentClass() !== false
                        ? ' extends ' . $reflection->getParentClass()->getShortName() : '')
                    . (($reflection->getInterfaceNames()) !== [] ? ' implements ' . implode(', ', array_map(
                        static fn (string $i): string => (new ReflectionClass($i))->getShortName(),
                        $reflection->getInterfaceNames(),
                    )) : '')
                    . PHP_EOL . '```' . PHP_EOL . PHP_EOL
                    . '```php' . PHP_EOL . 'namespace ' . $reflection->getNamespaceName() . ';' . PHP_EOL . '```' . PHP_EOL . PHP_EOL
                    . self::membersMarkdown($reflection);
                file_put_contents($classDir . '/' . $entry['name'] . '.md', $classMd);
            }
            file_put_contents($classDir . '/index.md', $nsIndex);

            // namespace レベル md は従来どおり概要表(GitHub の .md 参照入口)
            $md = '# ' . self::displayNamespace((string) $name) . "\n\n"
                . "> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)\n\n"
                . '| 名前 | 種類 | 概要 |' . "\n|---|---|---|\n";
            // リンクは .md のある場所基準(Auth/Rbac.md は Auth/ 配下にあるため
            // Auth/Rbac/<Class>.md への相対は './Rbac/<Class>.md'):
            $dirPart = str_contains($fileBase, '/') ? substr($fileBase, (int) strrpos($fileBase, '/') + 1) : $fileBase;
            $linkPrefix = $dirPart . '/';
            foreach ($entries as $entry) {
                $summary = (string) $entry['summary'];
                $summary = str_replace('|', '\\|', $summary);
                $md .= '| [' . $entry['name'] . '](./' . $linkPrefix . $entry['name'] . '.md) | '
                    . $entry['kind'] . ' | ' . $summary . ' |' . "\n";
            }
            file_put_contents($outDir . '/' . $fileBase . '.md', $md);
        }
        file_put_contents($outDir . '/index.md', $index);
    }

    /**
     * Namespace => classes discovered from the src directory tree
     * (one level of subdirectories per namespace segment group; deeper files
     * keep dots out of class names by using their path as the namespace).
     *
     * @return array<string, list<array{name: string, kind: string, summary: string}>>
     */
    public static function scanNamespaces(string $srcDir): array
    {
        $namespaces = [];
        foreach (glob(rtrim($srcDir, '/') . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $segment = basename((string) $dir);
            /** @var list<string> $files */
            $files = array_merge(
                glob($dir . '/*.php') ?: [],
                glob($dir . '/*/*.php') ?: [],
            );
            foreach ($files as $file) {
                $relative = substr((string) $file, strlen(rtrim($srcDir, '/')) + 1, -4);
                $className = 'Oikaze\\' . str_replace('/', '\\', $relative);

                if (!class_exists($className) && !interface_exists($className) && !trait_exists($className)) {
                    continue; // functions.php etc.
                }
                $reflection = new ReflectionClass($className);
                $doc = self::describe($reflection->getShortName(), '', $reflection->getDocComment());
                if ($doc === '__internal__') {
                    continue; // @internal class
                }
                $kind = $reflection->isInterface()
                    ? 'interface'
                    : ($reflection->isTrait()
                        ? 'trait'
                        : ($reflection->isEnum()
                            ? 'enum'
                            : ($reflection->isAbstract() ? 'abstract class' : 'class')));
                if (is_subclass_of($className, \Oikaze\Console\Command::class)) {
                    $kind = 'command'; // CLI クラスはコマンド辞典(docs/user-guide/12)で扱う
                }

                $namespaces[$reflection->getNamespaceName()][] = [
                    'name' => $reflection->getShortName(),
                    'kind' => $kind,
                    'summary' => $doc,
                ];
            }
        }
        ksort($namespaces);

        return $namespaces;
    }

    /** First PHPDoc line; '__internal__' when the class is @internal. */
    /** First paragraph (not just one line) of a PHPDoc block, minus tags. */
    private static function summary(string|false|null $docComment): string
    {
        if ($docComment === false || $docComment === null || $docComment === '') {
            return '';
        }
        // `@internal` only COUNTS as an exclusion tag when it is a tag line of its own;
        // prose that merely mentions "@internal" (e.g. these generator docs) must not hide the class
        if (preg_match('/^\s*\*\s*@internal\b/m', $docComment) === 1) {
            return '__internal__';
        }
        $paragraph = [];
        $inParagraph = false;
        foreach (preg_split('/\r\n|\n/', $docComment) ?: [] as $line) {
            $line = trim(preg_replace('/^\s*\/\*\*|\*\/\s*$/', '', $line) ?? $line);
            $line = preg_replace('/^\*\s*/', '', $line) ?? $line;
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '@')) {
                if ($inParagraph) {
                    break; // end of the first paragraph
                }
                continue;
            }
            $inParagraph = true;
            $paragraph[] = $line;
        }
        if ($paragraph === []) {
            return '';
        }

        return rtrim(implode(' ', $paragraph), '.');
    }

    /**
     * Description for `ClassShort::member` / class itself. Resolution order:
     * **curated Japanese dictionary → PHPDoc first paragraph → ''** (M49 方針:
     * クラスリファレンスの説明は常に日本語を優先)。
     */
    private static function describe(string $classShort, string $member, string|false|null $docComment): string
    {
        if (self::internalDoc($docComment)) {
            return '__internal__';
        }
        $curated = \Oikaze\Soyokaze\DocClassDescriptions::DESCRIPTIONS[$classShort . '::' . $member]
            ?? \Oikaze\Soyokaze\DocClassDescriptions::DESCRIPTIONS[$classShort . '::'] ?? '';
        if ($curated !== '') {
            return $curated;
        }

        return self::summary($docComment);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param array<string, list<array{name: string, kind: string, summary: string}>> $namespaces
     */
    private static function indexHtml(array $namespaces): string
    {
        $rows = '';
        foreach (array_keys($namespaces) as $namespace) {
            $base = self::fileBase($namespace);
            $rows .= '<tr><td><a href="' . self::escape($base) . '.html">'
                . self::escape($namespace) . '</a></td>'
                . '<td>' . count($namespaces[$namespace]) . '</td></tr>';
        }

        return <<<HTML
<p>Oikaze 公開クラスの一覧(自動生成:<code>bin/oikaze doc/class-list</code>)。
<code>@internal</code> メンバーは除外しています。</p>
<table><thead><tr><th>名前空間</th><th>クラス数</th></tr></thead><tbody>{$rows}</tbody></table>
HTML;
    }

    /**
     * @param string $namespace Oikaze\-prefixed namespace
     * @param list<array{name: string, kind: string, summary: string}> $entries
     */
    private static function namespaceHtml(string $namespace, array $entries): string
    {
        $sections = '';
        foreach ($entries as $entry) {
            $fqName = $namespace . '\\' . $entry['name'];
            $exists = class_exists($fqName) || interface_exists($fqName) || trait_exists($fqName);
        \assert($exists); // phpstan narrowing: the FQ symbol is loadable
          $reflection = new ReflectionClass($fqName);

            $section = '<h2 id="' . self::escape($fqName) . '">' . $entry['kind'] . ' ' . self::escape($fqName) . '</h2>';
            if ($entry['summary'] !== '') {
                $section .= '<p>' . self::escape($entry['summary']) . '</p>';
            }
            $section .= self::membersHtml($reflection);
            $sections .= $section;
        }

        return '<p>' . self::escape($namespace) . ' の公開メンバー。</p>' . $sections;
    }

    /**
     * M107: クラス単位の Markdown(membersHtml と同一の抽出条件)。
     *
     * @param ReflectionClass<object> $reflection
     * @return string
     */
    private static function membersMarkdown(ReflectionClass $reflection): string
    {
        $md = '';

        $constants = $reflection->getReflectionConstants();
        usort($constants, static fn (\ReflectionClassConstant $a, \ReflectionClassConstant $b): int =>
            strcmp($a->getName(), $b->getName()));
        $constRows = '';
        foreach ($constants as $constant) {
            if (!$constant->isPublic() || self::internalDoc($constant->getDocComment())) {
                continue;
            }
            $desc = self::describe($reflection->getShortName(), $constant->getName(), $constant->getDocComment());
            $desc = str_replace('|', '\\|', $desc);
            $constRows .= '| `const ' . $constant->getName() . '` | ' . $desc . ' |' . "\n";
        }
        if ($constRows !== '') {
            $md .= "## 定数\n\n| 定数 | 概要 |\n|---|---|\n\n" . $constRows;
        }

        $properties = $reflection->getProperties(\ReflectionProperty::IS_PUBLIC);
        usort($properties, static fn (\ReflectionProperty $a, \ReflectionProperty $b): int =>
            strcmp($a->getName(), $b->getName()));
        $propRows = '';
        foreach ($properties as $property) {
            if ($property->getDeclaringClass()->getName() !== $reflection->getName() || self::internalDoc($property->getDocComment())) {
                continue;
            }
            $declaring = $property->getDeclaringClass()->getName();
            $propertyType = $property->getType();
            $type = $propertyType !== null ? self::typeString($propertyType, $declaring) : '';
            $desc = str_replace('|', '\\|', self::describe($reflection->getShortName(), '$' . $property->getName(), $property->getDocComment()));
            $propRows .= '| `$' . $property->getName() . ': ' . ($type !== '' ? $type : 'mixed') . '` | ' . $desc . ' |' . "\n";
        }
        if ($propRows !== '') {
            $md .= "## プロパティ\n\n| プロパティ | 概要 |\n|---|---|\n\n" . $propRows;
        }

        $methodVisibility = $reflection->isTrait()
            ? \ReflectionMethod::IS_PUBLIC | \ReflectionMethod::IS_PROTECTED
            : \ReflectionMethod::IS_PUBLIC;
        $methods = $reflection->getMethods($methodVisibility);
        usort($methods, static fn (\ReflectionMethod $a, \ReflectionMethod $b): int =>
            strcmp($a->getName(), $b->getName()));
        $methodRows = '';
        foreach ($methods as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName() || self::internalDoc($method->getDocComment())) {
                continue;
            }
            $signature = '' . $method->getName() . '(' . implode(', ', array_map(
                    static fn (\ReflectionParameter $parameter): string =>
                        ($parameter->getType() !== null ? self::typeString($parameter->getType(), $method->getDeclaringClass()->getName()) . ' ' : '')
                        . '$' . $parameter->getName()
                        . ($parameter->isDefaultValueAvailable() ? ' = ' . self::renderDefault($parameter) : ''),
                    $method->getParameters(),
                )) . ')' . ($method->getReturnType() !== null ? ' : ' . self::typeString($method->getReturnType(), $method->getDeclaringClass()->getName()) : '');
            $desc = str_replace('|', '\\|', self::describe($reflection->getShortName(), $method->getName(), $method->getDocComment()));
            if ($desc === '') {
                $desc = '—';
            }
            $md .= '';
            $methodRows .= '| `' . ($method->isStatic()
                ? self::escape($reflection->getShortName()) . '::' . $signature
                : '->' . $signature) . '` | ' . $desc . ' |' . "\n";
        }
        if ($methodRows !== '') {
            $md .= "## メソッド\n\n| メソッド | 概要 |\n|---|---|\n\n" . $methodRows;
        }
        if ($md === '') {
            return '_public メンバーなし_';
        }

        return $md;
    }

    /**
     * Renormalises a reflected type string: PHP バージョン差異(self 系の解決有無)を
     * 一定に保つため、メソッドの宣言クラス自身を指す型は `self` に統一する。
     */
    private static function typeString(\ReflectionType $type, string $declaringClass): string
    {
        $name = (string) $type;
        $nullable = str_starts_with($name, '?');
        $core = trim($name, '?');

        // PHP 8.5 では self/static/parent が Reflection で FQCN に解決される。
        // バージョン差分を吸収し、宣言クラス自身を指す型は常に `self` 表記に統一する。
        if (in_array($core, ['self', 'static', 'parent'], true)
            || $core === $declaringClass
            || $core === '\\' . $declaringClass) {
            return ($nullable ? '?' : '') . 'self';
        }

        return $name;
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private static function membersHtml(ReflectionClass $reflection): string
    {
        $rows = '';

        $constants = $reflection->getReflectionConstants();
        usort($constants, static fn (\ReflectionClassConstant $a, \ReflectionClassConstant $b): int =>
            strcmp($a->getName(), $b->getName()));
        foreach ($constants as $constant) {
            if (!$constant->isPublic() || self::internalDoc($constant->getDocComment())) {
                continue;
            }
            $rows .= '<tr><td class="k">const</td><td><code>' . self::escape($constant->getName()) . '</code></td>'
                . '<td>' . self::escape(self::describe($reflection->getShortName(), self::escape($constant->getName()), $constant->getDocComment())) . '</td></tr>';
        }

        $properties = $reflection->getProperties(\ReflectionProperty::IS_PUBLIC);
        usort($properties, static fn (\ReflectionProperty $a, \ReflectionProperty $b): int =>
            strcmp($a->getName(), $b->getName()));
        foreach ($properties as $property) {
            if ($property->getDeclaringClass()->getName() !== $reflection->getName() || self::internalDoc($property->getDocComment())) {
                continue;
            }
            $declaring = $property->getDeclaringClass()->getName();
            $propertyType = $property->getType();
            $type = $propertyType !== null ? self::typeString($propertyType, $declaring) : '';
            $rows .= '<tr><td class="k">prop</td><td><code>' . self::escape('$' . $property->getName() . ($type !== '' ? ': ' . $type : '')) . '</code></td>'
                . '<td>' . self::escape(self::describe($reflection->getShortName(), '$' . $property->getName(), $property->getDocComment())) . '</td></tr>';
        }

        // trait の使用面は protected を含む — 組み込み先のクラスから呼ぶ
        // protected メソッドこそその API 例(GridEditTrait など)
        $methodVisibility = $reflection->isTrait()
            ? \ReflectionMethod::IS_PUBLIC | \ReflectionMethod::IS_PROTECTED
            : \ReflectionMethod::IS_PUBLIC;
        $methods = $reflection->getMethods($methodVisibility);
        // リフレクションの列挙順は PHP バージョンで異なることがある(trait mixin 等)。
        // 生成物の再ビルド差分ゼロ規約のため、メンバー名順に確定的ソートする。
        usort($methods, static fn (\ReflectionMethod $a, \ReflectionMethod $b): int =>
            strcmp($a->getName(), $b->getName()));
        foreach ($methods as $method) {
            $declaring = $method->getDeclaringClass()->getName();
            if ($declaring !== $reflection->getName()) {
                continue; // 継承メソッドは基底クラスのページに掲載
            }
            if (self::internalDoc($method->getDocComment())) {
                continue;
            }
            $signature = $method->getName() . '(' . implode(', ', array_map(
                static fn (\ReflectionParameter $parameter): string =>
                    ($parameter->getType() !== null ? self::typeString($parameter->getType(), $method->getDeclaringClass()->getName()) . ' ' : '')
                    . '$' . $parameter->getName()
                    . ($parameter->isDefaultValueAvailable() ? ' = ' . self::renderDefault($parameter) : ''),
                $method->getParameters(),
            )) . ')';

            $returnType = $method->getReturnType() !== null ? ' : ' . self::typeString($method->getReturnType(), $method->getDeclaringClass()->getName()) : '';
            $rows .= '<tr><td class="k">method</td><td><code>' . self::escape($signature) . $returnType . '</code></td>'
                . '<td>' . self::escape(self::describe($reflection->getShortName(), $method->getName(), $method->getDocComment())) . '</td></tr>';
        }

        if ($rows === '') {
            return '<p><em>public メンバーなし</em></p>';
        }

        return '<table><thead><tr><th>種別</th><th>シグネチャ</th><th>概要</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private static function internalDoc(string|false|null $docComment): bool
    {
        // only a standalone `@internal` tag line hides a member — mere mentions do not
        return is_string($docComment) && preg_match('/^\s*\*\s*@internal\b/m', $docComment) === 1;
    }

    private static function renderDefault(\ReflectionParameter $parameter): string
    {
        if (!$parameter->isDefaultValueAvailable()) {
            return '';
        }
        $value = $parameter->getDefaultValue();
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_string($value)) {
            return "'" . $value . "'";
        }

        return '…';
    }

    /** Display name: `Oikaze\Web` (adds the framework prefix once). */
    private static function displayNamespace(string $namespace): string
    {
        return self::escape(str_starts_with($namespace, 'Oikaze\\')
            ? $namespace
            : 'Oikaze\\' . $namespace);
    }

    /** namespace → relative path (Web, Db, Auth/Rbac) without the Oikaze\ prefix */
    private static function fileBase(string $namespace): string
    {
        $base = str_starts_with($namespace, 'Oikaze\\')
            ? substr($namespace, strlen('Oikaze\\'))
            : $namespace;

        return str_replace('\\', '/', $base);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application as ConsoleApp;
use Oikaze\Console\DocClassListCommand;
use Oikaze\Support\GuideBuilder;
use PHPUnit\Framework\TestCase;

/**
 * M50: class reference generation (reflection scan → HTML via the guide
 * template).
 */
final class DocClassListTest extends TestCase
{
    private string $out;

    protected function setUp(): void
    {
        $this->out = sys_get_temp_dir() . '/oikaze-m50-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->out));
    }

    public function testScanNamespacesCollectsPublicApi(): void
    {
        $namespaces = \Oikaze\Soyokaze\DocClassList::scanNamespaces('src');
        self::assertArrayHasKey('Oikaze\\Web', $namespaces);
        $names = array_column($namespaces['Oikaze\\Web'], 'name');
        self::assertContains('UrlResolver', $names);
        self::assertContains('SessionMiddleware', $names);

        // interfaces/traits are tagged, not lost
        $kinds = [];
        foreach ($namespaces as $entries) {
            foreach ($entries as $entry) {
                $kinds[] = $entry['kind'];
            }
        }
        self::assertContains('interface', $kinds);
        self::assertContains('trait', $kinds);
    }

    public function testWriteProducesIndexAndNamespacePages(): void
    {
        $guide = new GuideBuilder('guide/src', $this->out);
        mkdir($this->out, 0777, true);
        $written = \Oikaze\Soyokaze\DocClassList::write($guide, $this->out . '/class-reference', 'src');
        self::assertGreaterThan(20, $written);

        self::assertFileExists($this->out . '/class-reference/index.html');
        self::assertFileExists($this->out . '/class-reference/Web.html');
        self::assertFileExists($this->out . '/class-reference/Db.html');
        self::assertFileExists($this->out . '/class-reference/Auth/Rbac.html');

        $web = (string) file_get_contents($this->out . '/class-reference/Web.html');
        self::assertStringContainsString('guide-sidebar', $web);          // shared template
        self::assertStringContainsString('href="../index.html"', $web); // relative prefix (class-reference is one level deep)
        self::assertStringContainsString('UrlResolver', $web);
        self::assertStringContainsString('SessionMiddleware', $web);
        self::assertStringContainsString(': string', $web);              // return type signatures

        // private members stay out (CacheItem::$value is private; only its public API shows)
        $cache = (string) file_get_contents($this->out . '/class-reference/Cache.html');
        self::assertStringContainsString('CacheItem', $cache);
        self::assertDoesNotMatchRegularExpression('/private\s+\$/', $cache);
    }

    public function testIndexLinksEveryNamespaceAndSidebarIsDeduplicated(): void
    {
        $guide = new GuideBuilder('guide/src', $this->out);
        mkdir($this->out, 0777, true);
        // called twice (build guide + class list) → sidebar must deduplicate
        $guide->addTocEntry('クラスリファレンス', 'class-reference/index.html');
        \Oikaze\Soyokaze\DocClassList::write($guide, $this->out . '/class-reference', 'src');
        $guide->addTocEntry('クラスリファレンス', 'class-reference/index.html');

        $index = (string) file_get_contents($this->out . '/class-reference/index.html');

        // every generated namespace page is linked from the index
        foreach (['Web.html', 'Db.html', 'Console.html', 'Auth/Rbac.html', 'Web/Session.html'] as $link) {
            self::assertStringContainsString('href="' . $link . '"', $index);
        }
        // the literal \$rows placeholder never leaks (nowdoc interpolation bug)
        self::assertStringNotContainsString('$rows', $index);

        // sidebar has exactly ONE クラスリファレンス entry (dedupe)
        self::assertSame(1, substr_count($index, 'クラスリファレンス</a>'));
    }

    public function testCuratedDescriptionsFillPhpDocGaps(): void
    {
        $guide = new GuideBuilder('guide/src', $this->out);
        mkdir($this->out, 0777, true);
        \Oikaze\Soyokaze\DocClassList::write($guide, $this->out . '/class-reference', 'src');

        // Resolution order: PHPDoc first paragraph > curated dictionary > ''
        // (PHPDoc text may be English; the curated dictionary fills *gaps*.)
        $notifier = $this->out . '/class-reference/Notification.html';
        if (is_file($notifier)) {
            $html = (string) file_get_contents($notifier);
            // curated Japanese descriptions win (resolution order: curated → PHPDoc)
            self::assertStringContainsString('notifiable へ通知を経由送信する', $html); // Notifier::send (curated)
            // curated fills where PHPDoc is absent — empty cells only for __construct rows
            preg_match_all('/<td class="k">method<\/td><td><code>([^<]+)<\/td><td><\/td>/U', $html, $emptyRows);
            foreach ($emptyRows[1] as $signature) {
                self::assertStringContainsString('__construct', $signature, "method '$signature' lacks description");
            }
        }
        // curated dictionary contributes Japanese descriptions where PHPDoc is missing
        $webPage = (string) file_get_contents($this->out . '/class-reference/Web.html');
        self::assertStringContainsString('Web アプリを構成', $webPage); // Application::__construct curated
    }

    public function testCoversEveryClassInSrc(): void
    {
        $namespaces = \Oikaze\Soyokaze\DocClassList::scanNamespaces('src');
        $scanned = [];
        foreach ($namespaces as $ns => $entries) {
            foreach ($entries as $e) {
                $scanned[$ns . '\\' . $e['name']] = true;
            }
        }

        // every class/interface/trait file under src/ must be in the scan
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator('src', \FilesystemIterator::SKIP_DOTS));
        $missing = [];
        foreach ($it as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'md' && $file->getExtension() !== 'php') {
                continue;
            }
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents((string) $file);
            if (preg_match('/^\s*(?:abstract\s+|final\s+)?(?:class|interface|trait|enum)\s/m', $code) !== 1) {
                continue; // functions.php / message catalogs
            }
            $relative = substr((string) $file, 4, -4);
            $fq = 'Oikaze\\' . str_replace('/', '\\', $relative);
            if (!isset($scanned[$fq])) {
                $missing[] = $fq;
            }
        }
        self::assertSame([], $missing, 'classes missing from the class reference');
    }

    public function testCliGeneratesIntoOut(): void
    {
        $console = new ConsoleApp(
            ['doc/class-list' => DocClassListCommand::class, 'doc/build-guide' => \Oikaze\Console\DocBuildGuideCommand::class],
            envPath: null,
        );
        ob_start();
        $exit = $console->run(['oikaze', 'doc/class-list', '--out=' . $this->out . '/class-reference']);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit, $out);
        self::assertFileExists($this->out . '/class-reference/index.html');
        self::assertStringContainsString($this->out, $out);
    }
}

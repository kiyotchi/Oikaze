<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Assets\AssetManager;
use Oikaze\Spa\Spa;
use Oikaze\Spa\SpaRuntimeAsset;
use PHPUnit\Framework\TestCase;

/**
 * M33: SPA runtime asset delivery and shell integration.
 */
final class SpaRuntimeTest extends TestCase
{
    private string $runtimeBase;

    protected function setUp(): void
    {
        $this->runtimeBase = sys_get_temp_dir() . '/oikaze-m33-rt-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->runtimeBase) . ' 2>/dev/null');
    }

    private function manager(): AssetManager
    {
        return new AssetManager($this->runtimeBase, '/rt-assets/');
    }

    public function testRuntimeAssetPublishesHashedUrl(): void
    {
        $manager = $this->manager();
        [$css, $js] = $manager->ensure([SpaRuntimeAsset::class]);

        self::assertSame([], $css);
        self::assertCount(1, $js);
        $url = $js[0];
        self::assertMatchesRegularExpression('#^/rt-assets/oikaze_spa-[a-f0-9]+\.js$#', $url);

        // the published file matches the source
        $publishedPath = $this->runtimeBase . '/' . basename($url);
        self::assertFileExists($publishedPath);
        $source = (string) file_get_contents(__DIR__ . '/../../assets/spa/oikaze-spa.js');
        $published = (string) file_get_contents($publishedPath);
        self::assertSame(md5($source), md5($published));

        // repeated ensure() is idempotent (same hash URL)
        [$css2, $js2] = $manager->ensure([SpaRuntimeAsset::class]);
        self::assertSame($js[0], $js2[0]);
    }

    public function testShellLoadsRuntimeBeforeAppEntry(): void
    {
        $manifestPath = sys_get_temp_dir() . '/oikaze-m33-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($manifestPath, (string) json_encode([
            'scripts' => ['app-entry.js'],
            'styles' => ['app-entry.css'],
        ]));

        $spa = new Spa(['runtime' => true, 'manifest' => $manifestPath], $this->manager());

        // assets(): runtime first (mount/boot available to the app entry)
        $assets = $spa->assets();
        self::assertCount(1, $assets['runtime']);
        self::assertMatchesRegularExpression('#oikaze_spa-[a-f0-9]+\.js$#', $assets['runtime'][0]);

        $html = (string) $spa->render(new \Nyholm\Psr7\ServerRequest('GET', '/items/1'))->getBody();
        $runtimePos = strpos($html, 'oikaze_spa-');
        $entryPos = strpos($html, 'app-entry.js');
        self::assertNotFalse($runtimePos);
        self::assertNotFalse($entryPos);
        self::assertLessThan($entryPos, $runtimePos, 'runtime must precede the app entry');
        self::assertStringContainsString('<script type="module" src="' . $assets['runtime'][0] . '"></script>', $html);

        @unlink($manifestPath);
    }

    public function testShellWithoutAssetManagerStillRenders(): void
    {
        // no manager → no runtime tag, no crash (e.g. when assets are wired externally)
        $spa = new Spa(['runtime' => true]);
        $assets = $spa->assets();
        self::assertSame([], $assets['runtime']);

        $html = (string) $spa->render(new \Nyholm\Psr7\ServerRequest('GET', '/'))->getBody();
        self::assertStringNotContainsString('oikaze-spa-', $html);
        self::assertStringContainsString('id="oikaze-boot"', $html);
    }

    public function testRuntimeSourceIsCspSafe(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../assets/spa/oikaze-spa.js');
        self::assertDoesNotMatchRegularExpression('/\beval\s*\(/', $source);
        self::assertDoesNotMatchRegularExpression('/new\s+Function/', $source);
        self::assertDoesNotMatchRegularExpression('/document\.write/', $source);
        self::assertStringContainsString('export default OikazeSpa', $source); // ESM surface
        self::assertStringContainsString('window.OikazeSpa', $source);         // global surface
    }

    public function testNodeJsUnitTestRunner(): void
    {
        exec('node --version 2>/dev/null', $versionOutput, $versionCode);
        if ($versionCode !== 0) {
            self::markTestSkipped('Node.js is not installed; JS runtime tests are skipped.');

            return;
        }

        exec('node --test ' . escapeshellarg(__DIR__ . '/../js/spa-runtime.test.mjs') . ' 2>&1', $output, $exitCode);
        self::assertSame(0, $exitCode, "node --test failed:\n" . implode("\n", $output));
        $summary = implode("\n", $output);
        // レポーター形式に依存しない: node ≥20 は TAP "# pass N"、新しい node は "ℹ pass N"
        self::assertMatchesRegularExpression('/(?:ℹ|#)\\s*pass \\d+/', $summary);
    }
}

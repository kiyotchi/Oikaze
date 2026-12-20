<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\Formatter;
use Oikaze\Base\I18N;
use PHPUnit\Framework\TestCase;

/**
 * M31: locale-aware Formatter (intl + PHP fallback) and I18N plural /
 * multiple catalog sources.
 */
final class FormatterI18nTest extends TestCase
{
    protected function tearDown(): void
    {
        I18N::reset();
    }

    private static function setLang(string $lang): void
    {
        I18N::reset();
        I18N::setLocale($lang);
    }

    // ---- dates ------------------------------------------------------------------

    public function testAsDateIntl(): void
    {
        self::setLang('ja');
        $ja = (new Formatter())->asDate('2026-12-20');
        self::assertSame('2026年12月20日', $ja);

        self::setLang('en');
        $en = (new Formatter())->asDate('2026-12-20');
        self::assertSame('Dec 20, 2026', $en);
    }

    public function testAsDateFallback(): void
    {
        self::setLang('ja');
        $fallback = (new Formatter(['useIntl' => false]));
        self::assertSame('2026年12月20日', $fallback->asDate('2026-12-20'));
        self::assertSame('2026年12月20日 9:05:00', $fallback->asDatetime('2026-12-20 09:05:00'));

        self::setLang('en');
        $en = (new Formatter(['useIntl' => false]));
        self::assertSame('Dec 20, 2026', $en->asDate('2026-12-20'));
        self::assertSame('Dec 20, 2026, 9:05 AM', $en->asDatetime('2026-12-20 09:05:00'));
    }

    public function testExplicitFormatOverrides(): void
    {
        self::setLang('en');
        $formatter = new Formatter(['dateFormat' => 'Y/m/d']);
        self::assertSame('2026/12/20', $formatter->asDate('2026-12-20'));
    }

    public function testAsTimeAndTimestamp(): void
    {
        self::setLang('ja');
        $formatter = new Formatter();
        self::assertStringContainsString('9:05', $formatter->asTime('2026-12-20 09:05:07'));
        $expectedTs = (string) (new \DateTimeImmutable('2026-12-20T09:05:07+00:00'))->getTimestamp();
        self::assertSame($expectedTs, $formatter->asTimestamp('2026-12-20T09:05:07+00:00'));
        self::assertSame('', $formatter->asDate(null));
        self::assertSame('', $formatter->asDate('not-a-date'));
    }

    // ---- numbers ------------------------------------------------------------------

    public function testAsNumberIntl(): void
    {
        self::setLang('en');
        $formatter = new Formatter();
        self::assertSame('12,345.6', $formatter->asNumber(12345.6));
        self::assertSame('0.25', $formatter->asNumber(0.25, 2));

        self::setLang('ja');
        self::assertSame('12,346', (new Formatter())->asNumber(12345.6, 0));
    }

    public function testAsNumberFallback(): void
    {
        self::setLang('en');
        $formatter = new Formatter(['useIntl' => false]);
        self::assertSame('12,345.60', $formatter->asNumber(12345.6, 2));
        self::assertSame('12,345', $formatter->asNumber(12345));
        self::assertSame('', $formatter->asNumber(null));
    }

    public function testAsCurrency(): void
    {
        self::setLang('ja');
        $ja = (new Formatter())->asCurrency(1200);
        self::assertStringContainsString('1,200', $ja);

        self::setLang('en');
        $en = (new Formatter())->asCurrency(1200);
        self::assertStringContainsString('1,200', $en);
        self::assertStringContainsString('$', $en);

        self::setLang('en');
        $explicit = (new Formatter())->asCurrency(1200, 'EUR');
        self::assertStringContainsString('1,200', $explicit);
        self::assertStringContainsString('€', $explicit);
    }

    public function testAsCurrencyFallback(): void
    {
        self::setLang('ja');
        self::assertSame('1,200 円', (new Formatter(['useIntl' => false]))->asCurrency(1200));

        self::setLang('en');
        self::assertSame('$1,200.00', (new Formatter(['useIntl' => false]))->asCurrency(1200));
    }

    public function testAsPercent(): void
    {
        self::setLang('en');
        $formatter = new Formatter();
        self::assertSame('25%', $formatter->asPercent(0.25));
        self::assertSame('12.5%', $formatter->asPercent(0.125, 1));

        self::setLang('en');
        $fallback = new Formatter(['useIntl' => false]);
        self::assertSame('25%', $fallback->asPercent(0.25));
        self::assertSame('12.5%', $fallback->asPercent(0.125, 1));
        self::assertSame('', $fallback->asPercent(null));
    }

    public function testAsBooleanLocalized(): void
    {
        self::setLang('ja');
        self::assertSame('はい', (new Formatter())->asBoolean(true));
        self::assertSame('いいえ', (new Formatter())->asBoolean(0));

        self::setLang('en');
        self::assertSame('Yes', (new Formatter())->asBoolean('true'));
        self::assertSame('No', (new Formatter())->asBoolean(false));
    }

    public function testAsSize(): void
    {
        self::setLang('en');
        $formatter = new Formatter();
        self::assertSame('512 B', $formatter->asSize(512));
        self::assertSame('1.5 KB', $formatter->asSize(1536));
        self::assertSame('1.5 MB', $formatter->asSize(1500000, 1, decimal: true));

        self::setLang('en');
        self::assertSame('1.0 MB', (new Formatter(['useIntl' => false]))->asSize(1048576));
    }

    // ---- i18n plural / sources -------------------------------------------------------

    public function testPluralSelection(): void
    {
        self::setLang('en');
        self::assertSame('One item.', I18N::plural('app', 'items.one', 'items.many', 1));
        self::assertSame('3 items.', I18N::plural('app', 'items.one', 'items.many', 3));
        self::assertSame('1,234 items.', I18N::plural('app', 'items.one', 'items.many', 1234));
        self::assertSame('1.5 items.', I18N::plural('app', 'items.one', 'items.many', 1.5));

        self::setLang('ja');
        // Japanese has no plural forms: the singular key is always used
        self::assertStringContainsString('項目', I18N::plural('app', 'items.one', 'items.many', 5));
    }

    public function testMultipleCatalogSources(): void
    {
        $tmp = sys_get_temp_dir() . '/oikaze-m31-src-' . bin2hex(random_bytes(4));
        mkdir($tmp);
        file_put_contents($tmp . '/en.php', <<<'PHP'
<?php return ['app' => ['source.key' => 'from source', 'overridden' => 'source wins?']];
PHP);

        $appDir = sys_get_temp_dir() . '/oikaze-m31-app-' . bin2hex(random_bytes(4));
        mkdir($appDir);
        file_put_contents($appDir . '/en.php', <<<'PHP'
<?php return ['app' => ['overridden' => 'app wins']];
PHP);

        I18N::reset();
        I18N::setLocale('en');
        I18N::$sources = [$tmp];
        I18N::$appMessagesDir = $appDir;

        self::assertSame('from source', I18N::translate('app', 'source.key'));
        // the app dir still wins over sources
        self::assertSame('app wins', I18N::translate('app', 'overridden'));

        foreach (glob($tmp . '/*.php') ?: [] as $file) {
            @unlink((string) $file);
        }
        foreach (glob($appDir . '/*.php') ?: [] as $file) {
            @unlink((string) $file);
        }
        @rmdir($tmp);
        @rmdir($appDir);
    }

    public function testResetClearsSources(): void
    {
        I18N::$sources = ['/tmp/nowhere'];
        I18N::reset();
        self::assertSame([], I18N::$sources);
    }

    // ---- generated scaffold i18n ----------------------------------------------------

    public function testGeneratedScaffoldI18n(): void
    {
        $hash = 'm31' . bin2hex(random_bytes(4));
        $tmp = sys_get_temp_dir() . '/' . $hash;
        $ns = 'Oikaze\\Tests\\TmpM31\\' . $hash;
        mkdir($tmp);

        // auth scaffold with --i18n
        $files = (new \Oikaze\Soyokaze\AuthGenerator($tmp, $ns . '\\models', i18n: true))->generate();
        foreach ($files as $file) {
            self::assertTrue($file->write());
        }

        $controller = (string) file_get_contents($tmp . '/controllers/AuthController.php');
        self::assertStringContainsString("\\Oikaze\\Base\\t('app', 'auth.credentialsError')", $controller);
        self::assertStringNotContainsString('メールアドレスまたはパスワードが違います。', $controller);
        exec(\PHP_BINARY . ' -l ' . escapeshellarg($tmp . '/controllers/AuthController.php') . ' 2>&1', $lintOut, $lintCode);
        self::assertSame(0, $lintCode, implode("\n", $lintOut));

        $loginView = (string) file_get_contents($tmp . '/views/auth/login.php');
        self::assertStringContainsString("t('app', 'auth.login')", $loginView);
        self::assertStringContainsString("t('app', 'auth.rememberMe')", $loginView);

        // form view with --i18n (needs a model + schema)
        $db = new \Oikaze\Db\Connection(['dsn' => 'sqlite:' . sys_get_temp_dir() . "/{$hash}.sqlite"]);
        (new \Oikaze\Db\Migrator($db, __DIR__ . '/../migrations/'))->up();
        \Oikaze\Db\ActiveRecord::setDb($db);
        (new \Oikaze\Soyokaze\ModelGenerator($db, $ns . '\\models', $tmp . '/models'))->generate('messages')->write();
        require $tmp . '/models/Message.php';
        $modelClass = $ns . '\\models\\Message';

        $formFiles = (new \Oikaze\Soyokaze\FormGenerator(
            $db,
            $tmp . '/models',
            $tmp . '/views',
            $ns . '\\models',
            i18n: true,
        ))->generate($modelClass);
        foreach ($formFiles as $file) {
            self::assertTrue($file->write());
        }
        $formView = (string) file_get_contents($tmp . '/views/messages/form.php');
        self::assertStringContainsString("t('app', 'form.submit')", $formView);
        self::assertStringContainsString("t('app', 'form.title', ['name' => 'Message'])", $formView);
        exec(\PHP_BINARY . ' -l ' . escapeshellarg($tmp . '/views/messages/form.php') . ' 2>&1', $formLint, $formCode);
        self::assertSame(0, $formCode, implode("\n", $formLint));

        // cleanup
        foreach (['migrations' => false] as $unused) {} // no-op
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($tmp, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($tmp);
        @unlink(sys_get_temp_dir() . "/{$hash}.sqlite");
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Support\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        Env::reset();
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-env-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        Env::reset();
        if (is_dir($this->tmpDir)) {
            foreach ((array) glob($this->tmpDir . '/*') as $file) {
                @unlink((string) $file);
            }
            @rmdir($this->tmpDir);
        }
    }

    /** @return array<string, string> */
    private function parse(string $content): array
    {
        $file = $this->tmpDir . '/.env';
        file_put_contents($file, $content);

        return Env::parse($content);
    }

    public function testParseBasics(): void
    {
        $values = $this->parse(<<<'ENV'
# comment line

export APP_NAME="Oikaze Test"
APP_BASE=skeleton
QUOTED="oauth\nline"
ENV);

        self::assertSame('Oikaze Test', $values['APP_NAME']);
        self::assertSame('skeleton', $values['APP_BASE']);
        self::assertSame("oauth\nline", $values['QUOTED']);
    }

    public function testSingleQuotesAreLiteral(): void
    {
        $values = $this->parse(<<<'ENV'
SINGLE='${OTHER} \n kept'
ENV);

        self::assertSame('${OTHER} \\n kept', $values['SINGLE']);
    }

    public function testDoubleQuotesInterpolateAndEscape(): void
    {
        $values = $this->parse(<<<'ENV'
BASE=one
SECOND="${BASE}-two\ttab"
ENV);

        self::assertSame('one-two' . "\t" . 'tab', $values['SECOND']);
    }

    public function testUnquotedInlineComment(): void
    {
        $values = $this->parse('KEY=value # trailing comment
OTHER=other#nospace');

        self::assertSame('value', $values['KEY']);
        // no whitespace before '#': not a comment
        self::assertSame('other#nospace', $values['OTHER']);
    }

    public function testMissingVariablesInterpolateToEmpty(): void
    {
        $values = $this->parse(<<<'ENV'
MIXED=${NOT_DEFINED}-suffix
ENV);

        self::assertSame('-suffix', $values['MIXED']);
    }

    public function testLoadPopulatesEnvironment(): void
    {
        $file = $this->tmpDir . '/.env';
        file_put_contents($file, "OIKAZE_TEST_ONE=alpha\nOIKAZE_TEST_TWO=beta\n");

        self::assertSame(2, Env::load($file));

        self::assertSame('alpha', Env::get('OIKAZE_TEST_ONE'));
        self::assertSame('beta', getenv('OIKAZE_TEST_TWO'));
    }

    public function testImmutableDoesNotOverrideExistingEnvironment(): void
    {
        putenv('OIKAZE_TEST_IMMUTABLE=from-env');
        $_ENV['OIKAZE_TEST_IMMUTABLE'] = 'from-env';

        $file = $this->tmpDir . '/.env';
        file_put_contents($file, "OIKAZE_TEST_IMMUTABLE=from-file\n");

        self::assertSame(0, Env::load($file));
        self::assertSame('from-env', Env::get('OIKAZE_TEST_IMMUTABLE'));

        // explicit non-immutable load does overwrite
        self::assertSame(1, Env::load($file, immutable: false));
        self::assertSame('from-file', Env::get('OIKAZE_TEST_IMMUTABLE'));

        putenv('OIKAZE_TEST_IMMUTABLE');
        unset($_ENV['OIKAZE_TEST_IMMUTABLE'], $_SERVER['OIKAZE_TEST_IMMUTABLE']);
    }

    public function testLoadMissingFileIsNoop(): void
    {
        self::assertSame(0, Env::load($this->tmpDir . '/nope.env'));
    }

    public function testResetRemovesLoadedVariables(): void
    {
        $file = $this->tmpDir . '/.env';
        file_put_contents($file, "OIKAZE_TEST_RESET=yes\n");
        Env::load($file);
        self::assertSame('yes', Env::get('OIKAZE_TEST_RESET'));

        Env::reset();

        self::assertNull(Env::get('OIKAZE_TEST_RESET'));
        self::assertFalse(getenv('OIKAZE_TEST_RESET'));
    }

    public function testInvalidLinesAreIgnored(): void
    {
        $values = $this->parse("just a line\n1BAD=x\nGOOD=ok\n=");

        self::assertSame(['GOOD' => 'ok'], $values);
    }
}

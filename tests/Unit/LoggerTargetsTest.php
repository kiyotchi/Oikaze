<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Log\DbTarget;
use Oikaze\Log\FileTarget;
use Oikaze\Log\Logger;
use Oikaze\Log\StreamTarget;
use PHPUnit\Framework\TestCase;

/**
 * M28: multi-target logger — dispatch, level/category filtering, rotation and
 * context placeholder expansion.
 */
final class LoggerTargetsTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m28-log-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
            }
        }
    }

    private function path(string $name): string
    {
        return $this->tmpDir . '/' . $name;
    }

    public function testLegacySingleFilePath(): void
    {
        $logger = new Logger($this->path('legacy.log'));
        $logger->info('hello');

        $content = (string) file_get_contents($this->path('legacy.log'));
        self::assertStringContainsString('[INFO] hello', $content);
        self::assertMatchesRegularExpression('/\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\]/', $content);
    }

    public function testMultipleTargetsReceiveEntries(): void
    {
        $logger = new Logger(null, [
            'targets' => [
                new FileTarget(['path' => $this->path('a.log')]),
                new FileTarget(['path' => $this->path('b.log')]),
            ],
        ]);
        $logger->error('boom');

        self::assertStringContainsString('[ERROR] boom', (string) file_get_contents($this->path('a.log')));
        self::assertStringContainsString('[ERROR] boom', (string) file_get_contents($this->path('b.log')));
    }

    public function testLevelAndCategoryFilters(): void
    {
        $logger = new Logger(null, [
            'targets' => [
                ['class' => FileTarget::class, 'path' => $this->path('errors-only.log'), 'levels' => ['error']],
                new FileTarget(['path' => $this->path('no-sql.log'), 'except' => ['sql']]),
            ],
        ]);
        $logger->error('e1');
        $logger->error('e2-sql', ['category' => 'sql']);
        $logger->info('i-sql', ['category' => 'sql']);
        $logger->info('i-app');

        $errorsOnly = (string) file_get_contents($this->path('errors-only.log'));
        self::assertStringContainsString('e1', $errorsOnly);
        self::assertStringContainsString('e2-sql', $errorsOnly);   // target 1 has no category filter
        self::assertStringNotContainsString('i-sql', $errorsOnly);  // dropped by its level filter
        self::assertStringNotContainsString('i-app', $errorsOnly);

        $noSql = (string) file_get_contents($this->path('no-sql.log'));
        self::assertStringContainsString('e1', $noSql);
        self::assertStringContainsString('i-app', $noSql);
        self::assertStringNotContainsString('e2-sql', $noSql);      // dropped by its category filter
        self::assertStringNotContainsString('i-sql', $noSql);
    }

    public function testCategoryLineAndContext(): void
    {
        $logger = new Logger(null, ['targets' => [new FileTarget(['path' => $this->path('cat.log')])]]);
        $logger->info('slow query', ['category' => 'sql', 'duration' => 250]);

        $line = (string) trim((string) file_get_contents($this->path('cat.log')));
        self::assertSame(1, substr_count($line, '[INFO]'));
        self::assertStringContainsString('slow query', $line);
        self::assertStringContainsString('"duration":250', $line);
    }

    public function testPlaceholderExpansion(): void
    {
        $logger = new Logger(null, ['targets' => [new FileTarget(['path' => $this->path('ph.log')])]]);
        $logger->info('User {name} failed with {code}', ['name' => 'Taro', 'code' => 404, 'trace' => 'xyz']);

        $content = (string) file_get_contents($this->path('ph.log'));
        self::assertStringContainsString('User Taro failed with 404', $content);
        self::assertStringNotContainsString('name', explode('[INFO]', $content)[1]);
        self::assertStringContainsString('trace', $content); // unconsumed keys stay in context
    }

    /** 監査修正: context の機密値は redaction される(ネスト・プレースホルダ込み) */
    public function testSensitiveContextIsRedacted(): void
    {
        $logger = new Logger(null, ['targets' => [new FileTarget(['path' => $this->path('redact.log')])]]);
        $logger->info('login attempt', [
            'email' => 'taro@example.com', // 非機密キーはそのまま
            'password' => 'hunter2',
            'Auth-Key' => '0123456789abcdef',
            'user' => ['api_key' => 'sk-xxxx', 'note' => 'ok'],
        ]);
        $logger->warning('direct placeholder {token}', ['token' => 's3cr3t']);

        $content = (string) file_get_contents($this->path('redact.log'));
        self::assertStringContainsString('taro@example.com', $content);
        self::assertStringNotContainsString('hunter2', $content);
        self::assertStringNotContainsString('0123456789abcdef', $content);
        self::assertStringNotContainsString('sk-xxxx', $content);
        self::assertStringContainsString('note', $content);
        // プレースホルダ経路でも token は redaction 後に展開される
        self::assertStringContainsString('direct placeholder ***', $content);
    }

    public function testFileSizeRotation(): void
    {
        $path = $this->path('rotate.log');
        $target = new FileTarget([
            'path' => $path,
            'rotateBy' => 'size',
            'maxSize' => 100,   // one line is ~87 bytes → rotation on the 3rd/5th write
            'maxFiles' => 2,
        ]);
        $logger = new Logger(null, ['targets' => [$target]]);

        for ($i = 1; $i <= 6; $i++) {
            $logger->info('message number ' . $i . str_repeat('x', 40));
        }

        self::assertFileExists($path . '.1');
        self::assertFileExists($path . '.2');
        self::assertFileDoesNotExist($path . '.3');
        self::assertSame(2, substr_count((string) file_get_contents($path . '.2'), 'message number')); // oldest pair
        self::assertStringContainsString('message number 6', (string) file_get_contents($path));
    }

    public function testDateRotationUsesStampedFile(): void
    {
        $target = new FileTarget([
            'path' => $this->path('app.{date}.log'),
            'rotateBy' => 'date',
            'maxFiles' => 3,
        ]);
        $logger = new Logger(null, ['targets' => [$target]]);
        $logger->warning('stamped');

        $expected = $this->path('app.' . date('Y-m-d') . '.log');
        self::assertFileExists($expected);
        self::assertStringContainsString('[WARNING] stamped', (string) file_get_contents($expected));
    }

    public function testStreamTargetForStream(): void
    {
        $stream = fopen('php://memory', 'w+b');
        $target = StreamTarget::forStream($stream, ['levels' => ['info']]);
        $logger = new Logger(null, ['targets' => [$target]]);
        $logger->error('hidden');
        $logger->info('shown', ['k' => 'v']);

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        self::assertStringContainsString('[INFO] shown', $content);
        self::assertStringNotContainsString('hidden', $content);
    }

    public function testDbTargetWritesRows(): void
    {
        $db = new Connection(['dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m28-' . bin2hex(random_bytes(4)) . '.sqlite']);
        $target = new DbTarget(['connection' => $db]);
        $target->ensureTable();

        $logger = new Logger(null, ['targets' => [$target]]);
        $logger->info('db entry', ['category' => 'app', 'user' => 7]);

        $row = $db->createQuery()->from('log')->where(['message' => 'db entry'])->one();
        self::assertNotNull($row);
        self::assertSame('info', $row['level']);
        self::assertSame('app', $row['category']);
        self::assertStringContainsString('"user":7', (string) $row['context']);
    }

    public function testDbTargetWithoutConnectionDegrades(): void
    {
        $target = new DbTarget();
        $target->collect('error', 'app', 'no connection', []);
        self::assertTrue(true); // must not throw
    }
}

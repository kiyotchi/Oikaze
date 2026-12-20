<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * M40: CLI DX — route/list, migrate:fresh, db/seed (MakeGenerator tests
 * live in MakeGeneratorTest… folded in here via the soyokaze command).
 */
final class DxCliTest extends TestCase
{
    private string $tmpDir;

    private const SQLITE_TEMP = 'sqlite:';

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m40-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->tmpDir) . ' 2>/dev/null');
        foreach (glob(sys_get_temp_dir() . '/oikaze-m40-*.sqlite') ?: [] as $file) {
            @unlink((string) $file);
        }
    }

    /** Runs bin/oikaze as a real subprocess (captures STDOUT+STDERR, OIKAZE_LANG=en). */
    private function runCli(array $args): array
    {
        $root = dirname(__DIR__, 2);
        $escaped = implode(' ', array_map('escapeshellarg', $args));
        exec('cd ' . escapeshellarg($root) . ' && OIKAZE_LANG=en ' . escapeshellarg(\PHP_BINARY)
            . ' bin/oikaze ' . $escaped . ' 2>&1', $output, $exit);

        return [$exit, implode("\n", $output)];
    }


    // ---- route/list ---------------------------------------------------------

    public function testRouteListShowsControllersPrefixesAndJson(): void
    {
        $components = $this->tmpDir . '/components.php';
        file_put_contents($components, <<<'PHP'
<?php
return [
    Oikaze\Web\UrlResolver::class => [
        'controllerNamespace' => 'Oikaze\Tests\Support\Controllers',
        'pathPrefixes' => ['/api/v1' => 'Oikaze\Tests\Support\Controllers\api'],
        'rules' => ['GET /health' => 'site/health'],
        'classMap' => ['docs' => Oikaze\Tests\Support\Controllers\DocsController::class],
    ],
];
PHP);

        [$exit, $table] = $this->runCli(['route/list', '--components=' . $components]);
        self::assertSame(0, $exit, $table);
        self::assertStringContainsString('Oikaze\Tests\Support\Controllers\SiteController::actionIndex()', $table);
        self::assertStringContainsString('/api/v1/*', $table);
        self::assertStringContainsString('GET /health', $table);
        self::assertStringContainsString('spa-fallback', $table);

        [$exit, $json] = $this->runCli(['route/list', '--components=' . $components, '--json']);
        self::assertSame(0, $exit, $json);
        $rows = json_decode($json, true);
        self::assertIsArray($rows);
        $types = array_column($rows, 'type');
        self::assertContains('controller', $types);
        self::assertContains('prefix', $types);
        self::assertContains('rule', $types);
        self::assertContains('classMap', $types);
        self::assertContains('spa-fallback', $types);
    }

    // ---- migrate:fresh ------------------------------------------------------

    public function testMigrateFreshDropsAndReapplies(): void
    {
        $dbFile = sys_get_temp_dir() . '/oikaze-m40-' . bin2hex(random_bytes(4)) . '.sqlite';
        $dsn = self::SQLITE_TEMP . $dbFile;

        // populate first
        [$exit, $migrateOut] = $this->runCli(['db/migrate', '--path=' . __DIR__ . '/../migrations', '--config=' . $this->configFile($dsn)]);
        self::assertSame(0, $exit, $migrateOut);

        // insert a row to prove it disappears
        $db = new \Oikaze\Db\Connection(['dsn' => $dsn]);
        $db->createCommand()->setSql("INSERT INTO users (name, email) VALUES ('x', 'x@y.z')")->execute();
        $userCount = (int) $db->createCommand()->setSql('SELECT COUNT(*) FROM users')->queryScalar();
        self::assertSame(1, $userCount);

        // without --confirm → refused
        [$exit, $out] = $this->runCli(['migrate:fresh', '--config=' . $this->configFile($dsn)]);
        self::assertSame(2, $exit, $out);
        self::assertStringContainsString('--confirm', $out);

        // with --confirm → tables dropped, migrations reapplied
        [$exit, $out] = $this->runCli(['migrate:fresh', '--confirm', '--path=' . __DIR__ . '/../migrations', '--config=' . $this->configFile($dsn)]);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString('Dropped tables', $out);
        self::assertStringContainsString('M240115000001', $out);

        $userCount = (int) $db->createCommand()->setSql('SELECT COUNT(*) FROM users')->queryScalar();
        self::assertSame(0, $userCount);
    }

    private function configFile(string $dsn): string
    {
        $file = $this->tmpDir . '/config.php';
        file_put_contents($file, '<?php return ["dsn" => ' . var_export($dsn, true) . '];');

        return $file;
    }

    // ---- db/seed + soyokaze seed ---------------------------------------------

    public function testSeedFlow(): void
    {
        $dbFile = sys_get_temp_dir() . '/oikaze-m40-' . bin2hex(random_bytes(4)) . '.sqlite';
        $dsn = self::SQLITE_TEMP . $dbFile;
        $db = new \Oikaze\Db\Connection(['dsn' => $dsn]);
        (new \Oikaze\Db\Migrator($db, __DIR__ . '/../migrations/'))->up();
        (new \Oikaze\Db\SchemaBuilder($db))->createTable('demo_widgets', [
            'id' => new \Oikaze\Db\Column('pk'),
            'name' => new \Oikaze\Db\Column('string', notNull: true),
        ]);

        // generate DatabaseSeeder + DemoWidgetsSeeder
        [$exit, $out] = $this->runCli(['soyokaze', 'seed', '--name=demo-widgets', '--out=' . $this->tmpDir . '/app', '--namespace=SeedApp']);
        self::assertSame(0, $exit, $out);
        self::assertFileExists($this->tmpDir . '/app/seeds/DatabaseSeeder.php');
        $seederFile = $this->tmpDir . '/app/seeds/DemoWidgetsSeeder.php';
        self::assertFileExists($seederFile);

        // wire DatabaseSeeder to call the seeder, then run db/seed
        file_put_contents($this->tmpDir . '/app/seeds/DatabaseSeeder.php', <<<'PHP'
<?php
declare(strict_types=1);

namespace SeedApp\seeds;

use Oikaze\Db\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([DemoWidgetsSeeder::class]);
    }
}
PHP);

        [$exit, $out] = $this->runCli(['db/seed', '--path=' . $this->tmpDir . '/app/seeds', '--config=' . $this->configFile($dsn)]);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString('DemoWidgetsSeeder', $out);
        self::assertSame(0, (int) $db->createCommand()->setSql('SELECT COUNT(*) FROM demo_widgets')->queryScalar());
    }

    // ---- soyokaze job/middleware/command ---------------------------------------

    /** @return list<string> */
    private function make(string $type, string $name): string
    {
        [$exit, $out] = $this->runCli(['soyokaze', $type, '--name=' . $name, '--out=' . $this->tmpDir . '/app', '--namespace=MakeApp']);
        self::assertSame(0, $exit, $out);

        return $out;
    }

    public function testMakeGeneratorsProduceLintableClasses(): void
    {
        $this->make('job', 'welcome-mail');
        $this->make('middleware', 'trace Id');
        $this->make('command', 'cleanup-logs');
        $this->make('seed', 'users');

        foreach ([
            '/app/jobs/WelcomeMailJob.php',
            '/app/middleware/TraceIdMiddleware.php',
            '/app/commands/CleanupLogsCommand.php',
            '/app/seeds/UsersSeeder.php',
        ] as $suffix) {
            self::assertFileExists($this->tmpDir . $suffix, $suffix);
            exec(\PHP_BINARY . ' -l ' . escapeshellarg($this->tmpDir . $suffix) . ' 2>&1', $lintOut, $lintCode);
            self::assertSame(0, $lintCode, implode("\n", $lintOut));
        }

        // second --seed without DatabaseSeeder keeps the existing one
        [$exit, $out] = $this->runCli(['soyokaze', 'seed', '--name=posts', '--out=' . $this->tmpDir . '/app', '--namespace=MakeApp']);
        self::assertSame(0, $exit, $out);
        self::assertStringNotContainsString('/app/seeds/DatabaseSeeder.php', $out);

        // invalid make type → usage error
        [$exit] = $this->runCli(['soyokaze', 'widget', '--name=x']);
        self::assertSame(2, $exit);
    }

    public function testJobAndCommandSkeletonContent(): void
    {
        $this->make('job', 'render');
        $job = (string) file_get_contents($this->tmpDir . '/app/jobs/RenderJob.php');
        self::assertStringContainsString('implements JobInterface', $job);
        self::assertStringContainsString('queue/run', $job);

        $this->make('command', 'export');
        $command = (string) file_get_contents($this->tmpDir . '/app/commands/ExportCommand.php');
        self::assertStringContainsString("return 'export';", $command);
        self::assertStringContainsString('public function run(array $args = []): int', $command);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * M87: migrate/create・`--up=N`(N 件だけ適用)・`--down=N`・`--history`。
 */
final class MigrateCommandTest extends TestCase
{
    private string $tmpDir;

    /** @var list<string> */
    private array $versions = [];

    /** @var array<string, string> */
    private array $migrations = [
        't_a' => 't_a',
        't_b' => 't_b',
    ];

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-mig-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir . '/migrations', 0777, true);
        file_put_contents($this->tmpDir . '/db.sqlite', '');
        file_put_contents($this->tmpDir . '/db.php', "<?php return ['dsn' => 'sqlite:{$this->tmpDir}/db.sqlite'];\n");

        // 2 migration の雛形(up は CREATE / down は DROP)。
        // クラス名はテストプロセス内で一意(require_once)なのでランダム化する
        $base = substr((string) random_int(100000000000, 999999999998), 0, 10);
        $i = 0;
        foreach ($this->migrations as $const => $sql) {
            $i++;
            $const = 'T' . $i . '_' . $base;
            $version = 'M' . $base . $i;
            $this->versions[] = $version;
            $code = "<?php\n"
                . "declare(strict_types=1);\n"
                . "const $const = " . var_export($sql, true) . ";\n"
                . "final class $version extends \\Oikaze\\Db\\Migration\n"
                . "{\n"
                . "    public function up(): void { \$this->execute('CREATE TABLE ' . $const . ' (id integer primary key, name text)'); }\n"
                . "    public function down(): void { \$this->execute('DROP TABLE IF EXISTS ' . $const); }\n"
                . "}\n";
            file_put_contents($this->tmpDir . '/migrations/' . $version . '.php', $code);
        }
    }

    protected function tearDown(): void
    {
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($this->tmpDir);
    }

    private function runMigrate(array $args): array
    {
        $console = new Application([
            'migrate' => \Oikaze\Console\MigrateCommand::class,
            'migrate/create' => \Oikaze\Console\MigrateCreateCommand::class,
        ]);
        $full = ['oikaze', 'migrate', '--path=' . $this->tmpDir . '/migrations', '--config=' . $this->tmpDir . '/db.php'];

        ob_start();
        $exit = $console->run([...$full, ...$args]);
        $out = (string) ob_get_clean();

        return [$exit, $out];
    }

    private function connection(): Connection
    {
        return new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/db.sqlite']);
    }

    public function testCreateGeneratesMigrationSkeleton(): void
    {
        $console = new Application(['migrate/create' => \Oikaze\Console\MigrateCreateCommand::class]);
        ob_start();
        $exit = $console->run(['oikaze', 'migrate/create', '--name=create_posts', '--path=' . $this->tmpDir . '/migrations']);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit, $out);
        preg_match('/(M\d{12}_create_posts)\.php/', $out, $m);
        self::assertNotSame([], $m, $out);

        $file = $this->tmpDir . '/migrations/' . $m[1] . '.php';
        self::assertFileExists($file);

        // 生成コードは文法的に有効で、クラス名がファイル名と一致
        $code = (string) file_get_contents($file);
        self::assertStringContainsString('final class ' . $m[1] . ' extends \Oikaze\Db\Migration', $code);
        self::assertStringContainsString('public function up(): void', $code);
        self::assertStringContainsString('public function down(): void', $code);
    }

    public function testUpLimitAppliesOnlyNPending(): void
    {
        [$exit, $out] = $this->runMigrate(['--up=1']);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString($this->versions[0], $out);
        self::assertStringNotContainsString($this->versions[1], $out);

        // 2 件目は未適用
        $migrator = new Migrator($this->connection(), $this->tmpDir . '/migrations');
        self::assertTrue($migrator->isApplied($this->versions[0]));
        self::assertFalse($migrator->isApplied($this->versions[1]));

        // 続行(--up 無指定=全件)で残りが適用される
        [, $out2] = $this->runMigrate([]);
        self::assertStringContainsString($this->versions[1], $out2);
        self::assertTrue($migrator->isApplied($this->versions[1]));

        // 履歴表示
        [, $out3] = $this->runMigrate(['--history']);
        self::assertStringContainsString('適用済み: ' . $this->versions[0], $out3);
        self::assertStringContainsString('適用済み: ' . $this->versions[1], $out3);
        self::assertStringNotContainsString('Pending:', $out3);
    }

    public function testDownRollsBackSteps(): void
    {
        $this->runMigrate([]);

        [$exit, $out] = $this->runMigrate(['--down=1']);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString($this->versions[1], $out);

        $migrator = new Migrator($this->connection(), $this->tmpDir . '/migrations');
        self::assertTrue($migrator->isApplied($this->versions[0]));
        self::assertFalse($migrator->isApplied($this->versions[1]));

        // 履歴: step1 は適用済み・step2 は未適用と表示される
        [, $out2] = $this->runMigrate(['--history']);
        self::assertStringContainsString('適用済み: ' . $this->versions[0], $out2);
        self::assertStringContainsString('未適用: ' . $this->versions[1], $out2);
    }

    /**
     * M87: 位置引数 = バージョン指定 up(そのバージョンまで適用・含む)。
     * 前方一致は一意なときのみ解決(12 桁の先頭部分が衝突したら全体名を使う)。
     */
    public function testUpToAppliesVersionTarget(): void
    {
        [$exit, $out] = $this->runMigrate([$this->versions[0]]);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString($this->versions[0], $out);
        self::assertStringNotContainsString($this->versions[1], $out);

        // つづけて 2 件目もバージョン指定で適用
        [$exit2, $out2] = $this->runMigrate([$this->versions[1]]);
        self::assertSame(0, $exit2, $out2);
        self::assertStringContainsString($this->versions[1], $out2);

        // 未存在のバージョン指定はエラー(exit 1)
        $console = new Application([
            'migrate' => \Oikaze\Console\MigrateCommand::class,
        ]);
        ob_start();
        $exit3 = $console->run(['oikaze', 'migrate', '--path=' . $this->tmpDir . '/migrations', '--config=' . $this->tmpDir . '/db.php', 'ZZZ_nope']);
        ob_end_clean();
        self::assertSame(1, $exit3);
    }

    /**
     * M87: `--down-to=<バージョン>` — 対象より新しい適用を巻き戻し、対象は適用済みのまま。
     */
    public function testDownToRollsBackNewerVersions(): void
    {
        $this->runMigrate([]);

        [$exit, $out] = $this->runMigrate(['--down-to=' . $this->versions[0]]);
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString($this->versions[1], $out);

        $migrator = new Migrator($this->connection(), $this->tmpDir . '/migrations');
        self::assertSame([$this->versions[0]], $migrator->getAppliedVersions());
        self::assertTrue($migrator->isApplied($this->versions[0]));
        self::assertFalse($migrator->isApplied($this->versions[1]));

        // 対象はそのままなので再実行は no-op
        [$exit2, $out2] = $this->runMigrate(['--down-to=' . $this->versions[0]]);
        self::assertSame(0, $exit2, $out2);
        self::assertStringContainsString('ロールバックするマイグレーションはありません', $out2);
    }
}


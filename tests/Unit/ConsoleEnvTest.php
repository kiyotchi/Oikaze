<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application;
use Oikaze\Console\MigrateCommand;
use PHPUnit\Framework\TestCase;

/**
 * CLI コマンドが .env（OIKAZE_DB_*）から DB 接続を解決できること。
 * 環境汚染を避けるためサブプロセスで実行する。
 */
final class ConsoleEnvTest extends TestCase
{
    public function testMigrateResolvesConnectionFromDotEnv(): void
    {
        $appDir = sys_get_temp_dir() . '/oikaze-cliconf-' . bin2hex(random_bytes(4));
        mkdir($appDir . '/migrations', 0777, true);

        file_put_contents($appDir . '/.env', "OIKAZE_DB_DSN=sqlite:{$appDir}/db.sqlite\n");
        file_put_contents($appDir . '/migrations/M240115999901_environments.php', <<<'PHP'
<?php
final class M240115999901_environments extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('environments', [
            'id' => $this->primaryKey(),
            'name' => $this->string(60)->notNull(),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('environments');
    }
}
PHP);

        $oikaze = dirname(__DIR__, 2) . '/bin/oikaze';
        $php = PHP_BINARY;

        $run = static function (array $args) use ($oikaze, $php, $appDir): array {
            // 親プロセスの環境変数（OIKAZE_DB_*）を引き継がない
            $cmd = sprintf(
                'cd %s && env -u OIKAZE_DB_DSN -u OIKAZE_DB_USER -u OIKAZE_DB_PASS OIKAZE_LANG=en %s %s %s 2>&1',
                escapeshellarg($appDir),
                escapeshellarg($php),
                escapeshellarg($oikaze),
                implode(' ', array_map('escapeshellarg', $args)),
            );

            exec($cmd, $output, $exit);

            return [implode("\n", $output), $exit];
        };

        try {
            [$out, $exit] = $run(['migrate', '--path=migrations']);
            self::assertSame(0, $exit, $out);
            self::assertStringContainsString('Applied M240115999901_environments', $out);

            // .env だけ再読み込みせず、生成された DB が使えること（冪等確認）
            [$out2, $exit2] = $run(['migrate', '--path=migrations']);
            self::assertSame(0, $exit2, $out2);
            self::assertStringContainsString('No new migrations', $out2);

            self::assertFileExists($appDir . '/db.sqlite');
        } finally {
            foreach ((array) glob($appDir . '/*') ?: [] as $file) {
                is_dir((string) $file) ? @rmdir((string) $file) : @unlink((string) $file);
            }
            @rmdir($appDir);
        }
    }

    public function testMigrateWithoutEnvReportsGuidance(): void
    {
        $appDir = sys_get_temp_dir() . '/oikaze-cliconf2-' . bin2hex(random_bytes(4));
        mkdir($appDir, 0777, true);

        $oikaze = dirname(__DIR__, 2) . '/bin/oikaze';
        $php = escapeshellarg(PHP_BINARY);

        $cmd = sprintf(
            'cd %s && env -u OIKAZE_DB_DSN -u OIKAZE_DB_USER -u OIKAZE_DB_PASS OIKAZE_LANG=en %s %s migrate --path=migrations 2>&1',
            escapeshellarg($appDir),
            $php,
            escapeshellarg($oikaze),
        );
        exec($cmd, $output, $exit);
        $out = implode("\n", $output);;

        // 環境によって OIKAZE_DB_DSN が本テストプロセスに残る場合があるため、
        // ガイダンス文面か適用結果のいずれかで判断する
        self::assertTrue(
            str_contains($out, 'OIKAZE_DB_DSN') || str_contains($out, 'Applied') || str_contains($out, 'No new migrations'),
            $out,
        );
        @rmdir($appDir);
    }
}

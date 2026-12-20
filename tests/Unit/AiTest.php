<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Ai\AiComponent;
use Oikaze\Ai\ChatMessage;
use Oikaze\Ai\DbQueryTool;
use Oikaze\Ai\EchoDriver;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;

final class AiTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m7-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
    }

    public function testChatMessageHelpers(): void
    {
        $message = ChatMessage::fromArray(['role' => 'assistant', 'content' => 'hey']);
        self::assertSame('assistant', $message->role);

        // unknown roles fall back to user
        self::assertSame('user', ChatMessage::fromArray(['role' => 'hacker'])->role);
    }

    public function testEchoDriverStreamsChunks(): void
    {
        $driver = new EchoDriver();

        self::assertSame('echo: こんにちは', $driver->complete([
            ChatMessage::user('こんにちは'),
        ]));

        $chunks = iterator_to_array($driver->stream([ChatMessage::user('abc')]));
        self::assertSame('echo: abc', implode('', $chunks));
        self::assertGreaterThan(1, \count($chunks));
    }

    public function testAiComponentEchoRoundtripWithHistory(): void
    {
        $ai = new AiComponent(driver: 'echo');

        $answer = $ai->chat('挨拶して', [
            ChatMessage::assistant('前回の応答'),
        ]);

        self::assertSame('echo: 挨拶して', $answer);
    }

    public function testAiComponentRejectsUnknownDriver(): void
    {
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);

        (new AiComponent(driver: 'no/such/Class'))->resolve();
    }

    public function testDbQueryToolSelectOnly(): void
    {
        $tool = new DbQueryTool($this->db);

        $rows = $tool->query('SELECT id, author FROM messages ORDER BY id DESC LIMIT 5');
        self::assertIsArray($rows);
    }

    public function testDbQueryToolRejectsNonSelect(): void
    {
        $tool = new DbQueryTool($this->db);

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('DELETE FROM messages');
    }

    public function testDbQueryToolRejectsKeywordSmuggling(): void
    {
        $tool = new DbQueryTool($this->db);

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('SELECT * FROM messages WHERE author = (SELECT INSERT INTO x VALUES(1))');
    }

    public function testDbQueryToolTableWhitelist(): void
    {
        $tool = new DbQueryTool($this->db);

        $allowed = $tool->query('SELECT id FROM messages LIMIT 1', ['messages', 'users']);
        self::assertIsArray($allowed);
        self::assertIsArray($tool->query('SELECT m.id FROM `messages` m JOIN users u ON u.id = m.author LIMIT 1', ['messages', 'users']));

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('SELECT * FROM sqlite_master', ['messages']);
    }

    /** 監査修正: 複数文(;)は一律拒否(MULTI_STATEMENTS=false と合わせた二重防御) */
    public function testDbQueryToolRejectsMultiStatements(): void
    {
        $tool = new DbQueryTool($this->db);

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('SELECT 1; RENAME TABLE messages TO m2');
    }

    /** 監査修正: SELECT … INTO OUTFILE/DUMPFILE を拒否 */
    public function testDbQueryToolRejectsIntoOutfile(): void
    {
        $tool = new DbQueryTool($this->db);

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('SELECT body FROM messages INTO OUTFILE "/tmp/oikaze-x"', ['messages']);
    }

    /** 監査修正: 引用符付きテーブル名もホワイトリスト検査の対象にする */
    public function testDbQueryToolRejectsQuotedNonWhitelistedTable(): void
    {
        $tool = new DbQueryTool($this->db);

        $this->expectException(\InvalidArgumentException::class);
        $tool->query('SELECT * FROM `users`', ['messages']);
    }

    public function testDbQueryToolContextIsJson(): void
    {
        $tool = new DbQueryTool($this->db);
        $tool->maxRows = 5;

        $context = $tool->context('SELECT COUNT(*) AS cnt FROM users');

        self::assertJson($context);
        self::assertStringContainsString('cnt', $context);
    }
}

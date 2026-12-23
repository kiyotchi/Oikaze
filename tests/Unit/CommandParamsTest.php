<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * Command::bindValues() accepts both bare ('id') and colon-prefixed (':id')
 * placeholder keys — the colon form must not silently drop the binding
 * (found while implementing M62's GridEditTrait test).
 */
final class CommandParamsTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(['dsn' => 'sqlite::memory:']);
        ActiveRecord::setDb($this->connection);
        (new Migrator($this->connection, __DIR__ . '/../migrations/'))->up();

        $revision = new \Oikaze\Tests\Support\Models\Revision();
        $revision->load(['label' => 'v1']);
        $revision->save();
    }

    public function testBareKeyBinding(): void
    {
        $this->connection->createCommand()
            ->setSql('UPDATE revisions SET version = version + 5 WHERE id = :id')
            ->bindValues(['id' => 1])
            ->execute();

        self::assertSame(
            ['version' => 6],
            $this->connection->createQuery()->select('version')->from('revisions')->one(),
        );
    }

    public function testColonPrefixedKeyBinding(): void
    {
        $this->connection->createCommand()
            ->setSql('UPDATE revisions SET version = version + 5 WHERE id = :id')
            ->bindValues([':id' => 1])
            ->execute();

        self::assertSame(
            ['version' => 6],
            $this->connection->createQuery()->select('version')->from('revisions')->one(),
        );
    }
}

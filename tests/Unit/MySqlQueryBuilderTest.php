<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\QueryBuilder;
use Oikaze\Db\Query;
use PHPUnit\Framework\TestCase;

/**
 * MySQL SQL generation (no server needed: quoting is string-based).
 */
final class MySqlQueryBuilderTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(['dsn' => 'mysql:host=127.0.0.1;dbname=oikaze_test']);
    }

    public function testQuotingUsesBackticks(): void
    {
        self::assertSame('`users`', $this->connection->quoteTableName('users'));
        self::assertSame('`name`', $this->connection->quoteColumnName('name'));
        self::assertSame('`u`.`name`', $this->connection->quoteColumnName('u.name'));
    }

    public function testSimpleSelect(): void
    {
        $query = new \Oikaze\Db\Query($this->connection);
        $query->select(['id', 'name'])
            ->from('users')
            ->where(['status' => 1])
            ->orderBy(['id' => 'DESC'])
            ->limit(10)
            ->offset(20);

        [$sql, $params] = (new QueryBuilder($this->connection))->build($query);

        self::assertSame(
            'SELECT `id`, `name` FROM `users` WHERE (`status` = :p1) ORDER BY `id` DESC LIMIT 10 OFFSET 20',
            $sql,
        );
        self::assertSame(['p1' => 1], $params);
    }

    public function testOperators(): void
    {
        $query = new \Oikaze\Db\Query($this->connection);
        $query->select('id')
            ->from('users')
            ->where(['and', ['in', 'role', ['admin', 'user']], ['like', 'name', 'ai'], ['between', 'age', 20, 30], ['>', 'created_at', 100]])
            ->limit(5);

        [$sql, $params] = (new QueryBuilder($this->connection))->build($query);

        self::assertSame(
            'SELECT `id` FROM `users`'
            . ' WHERE (`role` IN (:p1, :p2)) AND (`name` LIKE :p3) AND (`age` BETWEEN :from AND :to) AND (`created_at` > :p4)'
            . ' LIMIT 5',
            $sql,
        );
        self::assertSame(['p1' => 'admin', 'p2' => 'user', 'p3' => '%ai%', 'from' => 20, 'to' => 30, 'p4' => 100], $params);
    }

    public function testJoinsAndGroup(): void
    {
        $query = new \Oikaze\Db\Query($this->connection);
        $query->select(['name'])
            ->from('users')
            ->join('INNER', 'posts', ['and', ['=', 'posts.user_id', (string) ($this->connection->quoteColumnName('u.id'))]])
            ->groupBy(['name']);

        [$sql, $params] = (new QueryBuilder($this->connection))->build($query);

        self::assertStringContainsString('JOIN `posts` ON', $sql);
        self::assertStringContainsString('GROUP BY `name`', $sql);
    }
}

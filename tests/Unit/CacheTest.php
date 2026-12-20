<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Cache\ArrayCache;
use Oikaze\Cache\Cache;
use Oikaze\Cache\FileCache;
use Oikaze\Cache\InvalidArgumentException;
use Oikaze\Cache\SimpleCacheAdapter;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Query;
use Oikaze\Tests\Support\Models\Author;
use PHPUnit\Framework\TestCase;

/**
 * M19: cache layer — PSR-6 pools, PSR-16 adapter, Cache facade,
 * query cache, schema cache and cache/flush integration.
 */
final class CacheTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m19-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                if ($item->isLink() || $item->isFile()) {
                    @unlink((string) $item->getPathname());
                } else {
                    @rmdir((string) $item->getPathname());
                }
            }
            @rmdir($this->tmpDir);
        }
    }

    private function sqliteDb(string $name = 'cache.sqlite'): Connection
    {
        $file = $this->tmpDir . '/' . $name;
        $db = new Connection(['dsn' => 'sqlite:' . $file]);
        $pdo = $db->getPdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        if ((int) $db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('items')->scalar() === 0) {
            $pdo->exec("INSERT INTO items (name) VALUES ('alpha'), ('beta'), ('gamma')");
        }

        return $db;
    }

    // ---- PSR-6 pools --------------------------------------------------------

    public function testPsr6BasicContract(): void
    {
        foreach ([new ArrayCache(), new FileCache($this->tmpDir . '/pool')] as $pool) {
            $this->assertPsr6Contract($pool);
        }
    }

    private function assertPsr6Contract(\Psr\Cache\CacheItemPoolInterface $pool): void
    {
        $item = $pool->getItem('greeting');
        self::assertInstanceOf(\Psr\Cache\CacheItemInterface::class, $item);
        self::assertSame('greeting', $item->getKey());
        self::assertFalse($item->isHit());
        self::assertNull($item->get());

        $item->set('hello');
        self::assertTrue($pool->save($item));
        self::assertTrue($pool->hasItem('greeting'));

        $hit = $pool->getItem('greeting');
        self::assertTrue($hit->isHit());
        self::assertSame('hello', $hit->get());

        // multiple values / null value support
        $nullItem = $pool->getItem('nullable');
        $nullItem->set(null);
        self::assertTrue($pool->save($nullItem));
        $nullHit = $pool->getItem('nullable');
        self::assertTrue($nullHit->isHit());
        self::assertNull($nullHit->get());

        $items = $pool->getItems(['greeting', 'missing', 'nullable']);
        self::assertSame(['greeting', 'missing', 'nullable'], array_keys($items));
        self::assertTrue($items['greeting']->isHit());
        self::assertFalse($items['missing']->isHit());
        self::assertTrue($items['nullable']->isHit());

        self::assertTrue($pool->deleteItem('greeting'));
        self::assertFalse($pool->hasItem('greeting'));
        self::assertTrue($pool->deleteItems(['nullable', 'missing']));
        self::assertFalse($pool->hasItem('nullable'));

        $item2 = $pool->getItem('a');
        $item2->set(1);
        $pool->save($item2);
        self::assertTrue($pool->clear());
        self::assertFalse($pool->hasItem('a'));
    }

    public function testDeferredSaveCommit(): void
    {
        $pool = new ArrayCache();

        $item = $pool->getItem('deferred');
        $item->set('later');
        self::assertTrue($pool->saveDeferred($item));
        self::assertFalse($pool->hasItem('deferred'));

        self::assertTrue($pool->commit());
        self::assertTrue($pool->hasItem('deferred'));
        self::assertSame('later', $pool->getItem('deferred')->get());
    }

    public function testInvalidKeysAreRejected(): void
    {
        $pool = new ArrayCache();
        foreach (['', 'a{b}', 'a}b', 'a(b)', 'a/b', 'a\\b', 'a@b', 'a:b'] as $badKey) {
            try {
                $pool->getItem($badKey);
                self::fail('Expected InvalidArgumentException for key "' . $badKey . '"');
            } catch (InvalidArgumentException $e) {
                self::assertInstanceOf(\Psr\Cache\InvalidArgumentException::class, $e);
                self::assertInstanceOf(\Psr\SimpleCache\InvalidArgumentException::class, $e);
            }
        }
    }

    public function testTtlExpirationWithClock(): void
    {
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };

        foreach ([new ArrayCache($clock), new FileCache($this->tmpDir . '/ttl', $clock)] as $pool) {
            $now = 1000;
            $item = $pool->getItem('ttl');
            $item->set('v')->expiresAfter(10);
            $pool->save($item);

            $now = 1009;
            self::assertTrue($pool->getItem('ttl')->isHit());

            $now = 1011;
            self::assertFalse($pool->getItem('ttl')->isHit());

            // expiresAt() with an explicit date
            $now = 2000;
            $item = $pool->getItem('until');
            $item->set('x')->expiresAt((new \DateTimeImmutable())->setTimestamp(2050));
            $pool->save($item);
            self::assertTrue($pool->getItem('until')->isHit());
            $now = 2051;
            self::assertFalse($pool->getItem('until')->isHit());

            // DateInterval TTL
            $now = 3000;
            $item = $pool->getItem('interval');
            $item->set('y')->expiresAfter(new \DateInterval('PT5S'));
            $pool->save($item);
            self::assertTrue($pool->getItem('interval')->isHit());
            $now = 3006;
            self::assertFalse($pool->getItem('interval')->isHit());

            // null TTL = never expires
            $now = 4000;
            $item = $pool->getItem('forever');
            $item->set('z')->expiresAfter(null);
            $pool->save($item);
            $now = 999999;
            self::assertTrue($pool->getItem('forever')->isHit());

            // zero/negative TTL = not stored
            $item = $pool->getItem('zero');
            $item->set('nope')->expiresAfter(0);
            $pool->save($item);
            self::assertFalse($pool->getItem('zero')->isHit());
        }
    }

    public function testFileCachePersistenceAtomicWriteAndCorruptionHandling(): void
    {
        $dir = $this->tmpDir . '/file-cache';

        $pool = new FileCache($dir);
        $item = $pool->getItem('persist');
        $item->set(['a' => 1, 'b' => 'two']);
        self::assertTrue($pool->save($item));

        // persisted across a new instance
        $pool2 = new FileCache($dir);
        $hit = $pool2->getItem('persist');
        self::assertTrue($hit->isHit());
        self::assertSame(['a' => 1, 'b' => 'two'], $hit->get());

        // no temp files left behind
        self::assertSame([], glob($dir . '/*.tmp') ?: []);

        // corrupt one cache file -> miss + cleanup
        $files = glob($dir . '/*.cache') ?: [];
        self::assertNotEmpty($files);
        file_put_contents($files[0], 'not-serialized');
        $corrupt = $pool2->getItem('persist');
        self::assertFalse($corrupt->isHit());
        self::assertFileDoesNotExist($files[0]);

        // flush removes every file and reports the removed count
        $pool2->saveDeferred($pool2->getItem('x')->set('1'));
        $pool2->commit();
        $pool2->saveDeferred($pool2->getItem('y')->set('2'));
        $pool2->commit();
        file_put_contents($dir . '/extra.txt', 'x');
        $removed = $pool2->flush();
        self::assertSame(3, $removed);
        self::assertSame([], glob($dir . '/*') ?: []);
    }

    public function testForeignCacheItemIsRejected(): void
    {
        $pool = new ArrayCache();
        $foreign = new class implements \Psr\Cache\CacheItemInterface {
            public function getKey(): string { return 'k'; }
            public function get(): mixed { return null; }
            public function isHit(): bool { return false; }
            public function set(mixed $value): static { return $this; }
            public function expiresAt(?\DateTimeInterface $expiration): static { return $this; }
            public function expiresAfter(int|\DateInterval|null $time): static { return $this; }
        };

        $this->expectException(InvalidArgumentException::class);
        $pool->save($foreign);
    }

    // ---- PSR-16 adapter / Cache facade -------------------------------------

    public function testSimpleCacheAdapter(): void
    {
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $adapter = new SimpleCacheAdapter(new ArrayCache($clock));

        self::assertInstanceOf(\Psr\SimpleCache\CacheInterface::class, $adapter);
        self::assertTrue($adapter->set('a', '1', 10));
        self::assertSame('1', $adapter->get('a'));
        self::assertSame('def', $adapter->get('missing', 'def'));
        self::assertTrue($adapter->has('a'));

        self::assertTrue($adapter->setMultiple(['b' => 2, 'c' => 3]));
        self::assertSame(['b' => 2, 'c' => 3, 'missing' => 'x'], $adapter->getMultiple(['b', 'c', 'missing'], 'x'));
        self::assertTrue($adapter->deleteMultiple(['b', 'c']));
        self::assertFalse($adapter->has('b'));
        self::assertFalse($adapter->has('c'));

        $now = 1011;
        self::assertSame('def', $adapter->get('a', 'def'));
        self::assertFalse($adapter->has('a'));

        $adapter->set('d', 4);
        self::assertTrue($adapter->delete('d'));
        $adapter->set('e', 5);
        self::assertTrue($adapter->clear());
        self::assertFalse($adapter->has('e'));

        $this->expectException(\Psr\SimpleCache\InvalidArgumentException::class);
        $adapter->get('bad{key}');
    }

    public function testCacheFacadeGetOrSetCountersAndFlush(): void
    {
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $cache = new Cache(new ArrayCache($clock));

        $calls = 0;
        $factory = static function () use (&$calls): string {
            $calls++;

            return 'value';
        };

        self::assertSame('value', $cache->getOrSet('k', $factory, 60));
        self::assertSame('value', $cache->getOrSet('k', $factory, 60));
        self::assertSame(1, $calls);
        self::assertSame(1, $cache->getHits());
        self::assertSame(1, $cache->getMisses());

        $now += 61;
        self::assertSame('value', $cache->getOrSet('k', $factory, 60));
        self::assertSame(2, $calls);
        self::assertSame(2, $cache->getMisses());

        // null values are cached too (hit, not miss)
        $nullCalls = 0;
        $nullFactory = static function () use (&$nullCalls): null {
            $nullCalls++;

            return null;
        };
        self::assertNull($cache->getOrSet('null', $nullFactory));
        self::assertNull($cache->getOrSet('null', $nullFactory));
        self::assertSame(1, $nullCalls);

        self::assertTrue($cache->set('x', 5));
        self::assertSame(5, $cache->get('x'));
        self::assertTrue($cache->delete('k'));
        self::assertFalse($cache->has('k'));
        self::assertTrue($cache->flush());
        self::assertFalse($cache->has('x'));

        $cache->resetCounters();
        self::assertSame(0, $cache->getHits());
        self::assertSame(0, $cache->getMisses());

        // PSR-16 view shares the same pool
        $cache->simple()->set('s', 'ok');
        self::assertSame('ok', $cache->simple()->get('s'));
    }

    // ---- query cache --------------------------------------------------------

    public function testQueryCacheAllOneScalarColumnCount(): void
    {
        $db = $this->sqliteDb();
        $db->cache = new Cache(new ArrayCache());

        $db->resetQueryCount();
        $query = $db->createQuery()->select('*')->from('items')->orderBy(['id' => 'ASC'])->cache(60);
        $rows1 = $query->all();
        self::assertSame(1, $db->getQueryCount());
        $rows2 = $query->all();
        self::assertSame(1, $db->getQueryCount()); // cached
        self::assertSame($rows1, $rows2);
        self::assertCount(3, $rows1);

        // one()
        $db->resetQueryCount();
        $oneQuery = $db->createQuery()->select('*')->from('items')->where(['id' => 2])->cache(60);
        $one1 = $oneQuery->one();
        $one2 = $oneQuery->one();
        self::assertSame(1, $db->getQueryCount());
        self::assertSame('beta', $one1['name']);
        self::assertSame($one1, $one2);

        // scalar()
        $db->resetQueryCount();
        $scalarQuery = $db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('items')->cache(60);
        self::assertSame(3, (int) $scalarQuery->scalar());
        self::assertSame(3, (int) $scalarQuery->scalar());
        self::assertSame(1, $db->getQueryCount());

        // column()
        $db->resetQueryCount();
        $columnQuery = $db->createQuery()->select('name')->from('items')->orderBy(['id' => 'ASC'])->cache(60);
        self::assertSame(['alpha', 'beta', 'gamma'], $columnQuery->column());
        self::assertSame(['alpha', 'beta', 'gamma'], $columnQuery->column());
        self::assertSame(1, $db->getQueryCount());

        // count()
        $db->resetQueryCount();
        $countQuery = $db->createQuery()->select('*')->from('items')->where(['id' => 1])->cache(60);
        self::assertSame(1, $countQuery->count());
        self::assertSame(1, $countQuery->count());
        self::assertSame(1, $db->getQueryCount());
    }

    public function testQueryCacheKeysDifferByParamsAndTtlBehavior(): void
    {
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $db = $this->sqliteDb();
        $db->cache = new Cache(new ArrayCache($clock));

        // different parameters -> different cache entries
        $q1 = $db->createQuery()->select('*')->from('items')->where(['id' => 1])->cache(60);
        $q2 = $db->createQuery()->select('*')->from('items')->where(['id' => 2])->cache(60);
        self::assertSame('alpha', $q1->one()['name']);
        self::assertSame('beta', $q2->one()['name']);

        // TTL expiration re-queries the DB
        $db->resetQueryCount();
        $ttlQuery = $db->createQuery()->select('*')->from('items')->orderBy(['id' => 'ASC'])->cache(10);
        $ttlQuery->all();
        self::assertSame(1, $db->getQueryCount());
        $db->resetQueryCount();
        $now += 11;
        $ttlQuery->all();
        self::assertSame(1, $db->getQueryCount()); // expired -> DB again

        // duration 0 = never expires
        $db->resetQueryCount();
        $forever = $db->createQuery()->select('*')->from('items')->orderBy(['id' => 'DESC'])->cache(0);
        $forever->all();
        $db->resetQueryCount();
        $now += 100000;
        $forever->all();
        self::assertSame(0, $db->getQueryCount());

        // null / negative = caching disabled
        $db->resetQueryCount();
        $disabled = $db->createQuery()->select('*')->from('items')->orderBy(['id' => 'ASC'])->cache(null);
        $disabled->all();
        $disabled->all();
        self::assertSame(2, $db->getQueryCount());

        $db->resetQueryCount();
        $negative = $db->createQuery()->select('*')->from('items')->cache(-1);
        $negative->all();
        self::assertSame(1, $db->getQueryCount());
    }

    public function testQueryCacheRequiresCacheAndRejectsInvalidDuration(): void
    {
        $db = $this->sqliteDb();
        $query = $db->createQuery()->select('*')->from('items')->cache(60);

        try {
            $query->all();
            self::fail('Expected InvalidConfigException when no cache is configured');
        } catch (InvalidConfigException $e) {
            self::assertStringContainsString('Cache', $e->getMessage());
        }

        $db->cache = new Cache(new ArrayCache());
        $bad = $db->createQuery()->select('*')->from('items')->cache('not-a-valid-time');
        $this->expectException(InvalidArgumentException::class);
        $bad->all();
    }

    public function testActiveQueryCacheAndCountPropagation(): void
    {
        $db = $this->sqliteDb();
        $db->getPdo()->exec('CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $db->getPdo()->exec("INSERT INTO authors (name) VALUES ('Alice'), ('Bob')");
        ActiveRecord::setDb($db);
        $db->cache = new Cache(new ArrayCache());

        // warm the in-memory schema cache so only query statements are counted
        Author::find()->limit(1)->all();

        $db->resetQueryCount();
        $query = Author::find()->orderBy(['id' => 'ASC'])->cache(60);
        $authors1 = $query->all();
        self::assertSame(1, $db->getQueryCount());
        $authors2 = $query->all();
        self::assertSame(1, $db->getQueryCount());
        self::assertCount(2, $authors1);
        self::assertSame('Alice', $authors2[0]->name);

        // ActiveQuery::count() propagates cacheDuration
        $db->resetQueryCount();
        $countQuery = Author::find()->cache(60);
        self::assertSame(2, $countQuery->count());
        self::assertSame(2, $countQuery->count());
        self::assertSame(1, $db->getQueryCount());

        // ActiveQuery::one() via fetchRows cache
        $db->resetQueryCount();
        $one = Author::find()->where(['id' => 1])->cache(60);
        self::assertSame('Alice', $one->one()?->name);
        self::assertSame('Alice', $one->one()?->name);
        self::assertSame(1, $db->getQueryCount());
    }

    public function testDbCacheContractExpiryAndCorruption(): void
    {
        $db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/dbcache.sqlite']);
        $db->getPdo()->exec(
            'CREATE TABLE cache_item (key_hash VARCHAR(64) PRIMARY KEY, value TEXT NOT NULL, expires INTEGER NULL)',
        );
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $pool = new \Oikaze\Cache\DbCache($db, 'cache_item', $clock);

        $this->assertPsr6Contract($pool);

        $item = $pool->getItem('expiring');
        $item->set(['a' => 1])->expiresAfter(10);
        $pool->save($item);
        $now = 1005;
        self::assertSame(['a' => 1], $pool->getItem('expiring')->get());
        $now = 1011;
        self::assertFalse($pool->getItem('expiring')->isHit());

        $item = $pool->getItem('corrupt');
        $item->set('ok');
        $pool->save($item);
        $db->getPdo()->exec("UPDATE cache_item SET value = 'not-base64!!' WHERE key_hash = '" . hash('sha256', 'corrupt') . "'");
        self::assertFalse($pool->getItem('corrupt')->isHit());
    }

    public function testApcuCacheWhenExtensionIsAvailable(): void
    {
        if (!\function_exists('apcu_store')) {
            // without ext-apcu the constructor explains the requirement
            $this->expectException(\RuntimeException::class);
            new \Oikaze\Cache\ApcuCache();

            return;
        }
        try {
            $this->assertPsr6Contract(new \Oikaze\Cache\ApcuCache('oikaze.test.' . bin2hex(random_bytes(4)) . '.'));
        } catch (\RuntimeException $e) {
            // インストール済みでも CLI から使えない環境（apc.enable_cli=0）は skip
            $this->markTestSkipped('APCu installed but not usable on CLI: ' . $e->getMessage());
        }
    }

    public function testApplicationRegistersCacheAndAttachesToConnection(): void
    {
        $db = $this->sqliteDb('app.sqlite');
        $app = new \Oikaze\Web\Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'envPath' => false,
                'components' => [Connection::class => $db],
            ],
        );

        self::assertInstanceOf(Cache::class, $app->cache);
        self::assertInstanceOf(FileCache::class, $app->cache->pool());
        self::assertSame($app->cache, $db->cache);

        // the default FileCache is usable through the application cache component
        $app->cache->set('app-key', 'app-value', 60);
        self::assertSame('app-value', $app->cache->get('app-key'));
    }

    public function testSchemaCachePersistsAcrossConnections(): void
    {
        $file = $this->tmpDir . '/schema.sqlite';
        $now = 1000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $cache = new Cache(new ArrayCache($clock));

        $db1 = new Connection(['dsn' => 'sqlite:' . $file]);
        $db1->getPdo()->exec('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $db1->cache = $cache;
        $db1->schemaCacheDuration = 60;
        $schema1 = $db1->getSchema()->getTableSchema('items');
        self::assertNotNull($schema1);
        self::assertSame(['id', 'name'], $schema1->getColumnNames());

        // second connection with the same cache hits the cached schema (no queries)
        $db2 = new Connection(['dsn' => 'sqlite:' . $file]);
        $db2->cache = $cache;
        $db2->schemaCacheDuration = 60;
        $db2->resetQueryCount();
        $schema2 = $db2->getSchema()->getTableSchema('items');
        self::assertNotNull($schema2);
        self::assertSame(0, $db2->getQueryCount());
        self::assertSame($schema1->getColumnNames(), $schema2->getColumnNames());

        // after TTL expiry it introspects again
        $now += 61;
        $db3 = new Connection(['dsn' => 'sqlite:' . $file]);
        $db3->cache = $cache;
        $db3->schemaCacheDuration = 60;
        $db3->resetQueryCount();
        $schema3 = $db3->getSchema()->getTableSchema('items');
        self::assertNotNull($schema3);
        self::assertGreaterThan(0, $db3->getQueryCount());
    }
}

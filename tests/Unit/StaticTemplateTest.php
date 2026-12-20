<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\StaticTemplate\ModelTemplateRuntime;
use Oikaze\Web\StaticTemplate\StaticTemplateException;
use PHPUnit\Framework\TestCase;

/**
 * M17: static templates (public/*.php) — routing fallback, model helpers,
 * static/dynamic sort, relations, security and error handling.
 */
final class StaticTemplateTest extends TestCase
{
    private string $tmpDir;

    private string $publicDir;

    private Connection $db;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-st-' . bin2hex(random_bytes(4));
        $this->publicDir = $this->tmpDir . '/public';
        mkdir($this->publicDir . '/shop', 0777, true);
        mkdir($this->tmpDir . '/views', 0777, true);

        $this->db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/static.sqlite']);
        $pdo = $this->db->getPdo();
        $pdo->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, city TEXT, age INTEGER, created_at TEXT)');
        $pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NOT NULL, item TEXT, point INTEGER NOT NULL DEFAULT 0, sort_no INTEGER NOT NULL DEFAULT 0)');
        $pdo->exec('CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER, city TEXT, body TEXT)');
        $pdo->exec('CREATE TABLE pair_items (a INTEGER NOT NULL, b INTEGER NOT NULL, v TEXT, PRIMARY KEY (a, b))');

        $insert = $pdo->prepare('INSERT INTO customers (name, city, age, created_at) VALUES (?, ?, ?, ?)');
        for ($i = 1; $i <= 30; $i++) {
            $city = match ($i % 3) {
                0 => 'Tokyo',
                1 => 'Osaka',
                default => 'Nagoya',
            };
            $insert->execute([
                sprintf('Customer %02d', $i),
                $city,
                20 + ($i % 5),
                sprintf('2026-01-%02d', $i),
            ]);
        }

        $pdo->exec("INSERT INTO orders (customer_id, item, point, sort_no) VALUES (1, 'A', 0, 1), (1, 'B', 10, 2), (1, 'C', 5, 1), (3, 'D', 7, 1)");
        $pdo->exec("INSERT INTO notes (customer_id, city, body) VALUES (1, 'Osaka', 'match1'), (1, 'Tokyo', 'no-match'), (2, 'Nagoya', 'other')");
        $pdo->exec("INSERT INTO pair_items (a, b, v) VALUES (1, 2, 'x'), (1, 1, 'x'), (2, 1, 'x'), (2, 2, 'y')");

        $this->writeTemplates();
    }

    protected function tearDown(): void
    {
        ModelTemplateRuntime::end();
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

    private function template(string $relative, string $code): void
    {
        file_put_contents($this->publicDir . '/' . $relative, $code);
    }

    private function writeTemplates(): void
    {
        $this->template('customer.php', <<<'PHP'
<?php echo 'CUSTOMER:' . ($_GET['name'] ?? 'none');
PHP);
        $this->template('shop/customer.php', <<<'PHP'
<?php echo 'SHOP-CUSTOMER';
PHP);
        $this->template('site.php', <<<'PHP'
<?php echo 'STATIC-SITE';
PHP);
        $this->template('index.php', <<<'PHP'
<?php echo 'STATIC-INDEX';
PHP);
        $this->template('style.css', 'body{}');
        $this->template('throw.php', <<<'PHP'
<?php
ob_start();
echo 'partial-buffered';
throw new RuntimeException('static template boom');
PHP);
        $this->template('superglobals.php', <<<'PHP'
<?php
echo json_encode([
    'q' => $_GET['q'] ?? null,
    'preset' => $_GET['preset'] ?? null,
    'method' => $_SERVER['REQUEST_METHOD'] ?? null,
    'uri' => $_SERVER['REQUEST_URI'] ?? null,
    'query' => $_SERVER['QUERY_STRING'] ?? null,
]);
PHP);
        $this->template('broken.php', <<<'PHP'
<?php
$modelObject = createModelObject(['tableName' => 'customers', 'key' => 'id']);
echo 'never';
PHP);
        $this->template('invalid_order.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'customers',
    'key' => 'id',
    'orderBy' => ['id' => 'SIDEWAYS'],
]);
echo 'never';
PHP);
        $this->template('customers.php', <<<'PHP'
<?php
loadModelTemplate();
$modelTemplate = [
    'tableName' => 'customers',
    'key' => 'id',
    'query' => [],
    'orderBy' => ['id' => 'ASC'],
    'sortable' => ['id', 'name', 'city', 'created_at', 'age'],
];
if (isset($_GET['city'])) {
    $modelTemplate['query'][] = ['=', 'city', $_GET['city']];
}
if (isset($_GET['q'])) {
    $modelTemplate['query'][] = ['OR', ['LIKE', 'name', $_GET['q']], ['LIKE', 'city', $_GET['q']]];
}
if (isset($_GET['ids'])) {
    $ids = array_values(array_filter(array_map('intval', explode(',', (string) $_GET['ids'])), static fn (int $v): bool => $v > 0));
    $modelTemplate['query'][] = ['IN', 'id', $ids];
}
if (isset($_GET['min_age'])) {
    $modelTemplate['query'][] = ['>=', 'age', (int) $_GET['min_age']];
}
$modelObject = createModelObject($modelTemplate);
echo json_encode([
    'count' => $modelObject['count'],
    'offset' => $modelObject['offset'],
    'limit' => $modelObject['limit'],
    'ids' => array_map(static fn ($model): int => (int) $model->id, $modelObject['model']),
    'names' => array_map(static fn ($model): string => (string) $model->name, $modelObject['model']),
]);
PHP);
        $this->template('small.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'customers',
    'key' => 'id',
    'limit' => 2,
    'offsetKey' => 'start',
    'orderBy' => ['id' => 'DESC'],
]);
echo json_encode([
    'count' => $modelObject['count'],
    'offset' => $modelObject['offset'],
    'limit' => $modelObject['limit'],
    'ids' => array_map(static fn ($model): int => (int) $model->id, $modelObject['model']),
]);
PHP);
        $this->template('sorted.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'customers',
    'key' => 'id',
    'orderBy' => ['age' => 'DESC', 'id' => 'ASC'],
    'limit' => 30,
]);
echo json_encode(array_map(
    static fn ($model): array => ['id' => (int) $model->id, 'age' => (int) $model->age],
    $modelObject['model'],
));
PHP);
        $this->template('sortkey.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'customers',
    'key' => 'id',
    'sortable' => ['id', 'name'],
    'sortKey' => 'order',
    'limit' => 5,
]);
echo json_encode(array_map(static fn ($model): int => (int) $model->id, $modelObject['model']));
PHP);
        $this->template('relations.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'customers',
    'key' => 'id',
    'query' => [['IN', 'id', [1, 2, 3]]],
    'orderBy' => ['id' => 'ASC'],
    'limit' => 10,
    'relation' => [
        [
            'tableName' => 'orders',
            'key' => 'id',
            'objectName' => 'orders',
            'relation' => ['customer_id' => 'id'],
            'query' => [['>', 'point', 0]],
            'orderBy' => ['sort_no' => 'ASC', 'id' => 'ASC'],
        ],
        [
            'tableName' => 'notes',
            'key' => 'id',
            'objectName' => 'notes',
            'relation' => ['customer_id' => 'id', 'city' => 'city'],
            'orderBy' => ['id' => 'ASC'],
        ],
    ],
]);
$out = [];
foreach ($modelObject['model'] as $model) {
    $first = $model->orders;
    $second = $model->orders;
    $out[] = [
        'id' => (int) $model->id,
        'orders' => array_map(static fn ($o): array => [(int) $o->id, $o->item, (int) $o->point], $first),
        'orders_cached' => $first === $second,
        'notes' => array_map(static fn ($n): string => (string) $n->body, $model->notes),
    ];
}
echo json_encode($out);
PHP);
        $this->template('pair.php', <<<'PHP'
<?php
loadModelTemplate();
$modelObject = createModelObject([
    'tableName' => 'pair_items',
    'key' => ['a', 'b'],
    'sortable' => ['v'],
    'limit' => 10,
]);
echo json_encode(array_map(
    static fn ($model): array => [(int) $model->a, (int) $model->b, $model->v, $model->getKey()],
    $modelObject['model'],
));
PHP);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function app(array $config = []): Application
    {
        return new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: array_merge([
                'viewPath' => __DIR__ . '/../views',
                'staticTemplates' => ['publicPath' => $this->publicDir],
                'components' => [Connection::class => $this->db],
            ], $config),
        );
    }

    private function get(Application $app, string $method, string $path, array $headers = []): \Psr\Http\Message\ResponseInterface
    {
        return $app->handle(RequestFactory::create($method, $path, $headers));
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(Application $app, string $path): array
    {
        $response = $this->get($app, 'GET', $path);
        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        $decoded = json_decode($body, true);
        self::assertIsArray($decoded, $body);

        return $decoded;
    }

    // ---- routing / fallback -------------------------------------------------

    public function testUrlMappingAndExtensionSuffix(): void
    {
        $app = $this->app();

        $r1 = $this->get($app, 'GET', '/customer?name=Ai');
        self::assertSame(200, $r1->getStatusCode());
        self::assertSame('CUSTOMER:Ai', (string) $r1->getBody());
        self::assertSame('text/html; charset=UTF-8', $r1->getHeaderLine('Content-Type'));

        self::assertSame('CUSTOMER:none', (string) $this->get($app, 'GET', '/customer.php')->getBody());
        self::assertSame('CUSTOMER:none', (string) $this->get($app, 'GET', '/customer/')->getBody());
        self::assertSame('SHOP-CUSTOMER', (string) $this->get($app, 'GET', '/shop/customer')->getBody());

        $head = $this->get($app, 'HEAD', '/customer');
        self::assertSame(200, $head->getStatusCode());
    }

    public function testControllerRouteTakesPriorityOverStaticTemplate(): void
    {
        $app = $this->app();

        $response = $this->get($app, 'GET', '/site');
        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello, Oikaze!', $body);
        self::assertStringNotContainsString('STATIC-SITE', $body);
    }

    public function testReservedIndexAndNonPhpPathsAreNotTemplates(): void
    {
        $app = $this->app();

        foreach (['/index', '/index.php', '/style.css'] as $path) {
            $response = $this->get($app, 'GET', $path);
            self::assertSame(404, $response->getStatusCode(), $path);
            self::assertStringNotContainsString('STATIC-INDEX', (string) $response->getBody());
        }
    }

    public function testNonGetHeadMethodReturns405WhenTemplateExists(): void
    {
        $app = $this->app();

        $response = $this->get($app, 'POST', '/customer');
        self::assertSame(405, $response->getStatusCode());
        self::assertStringNotContainsString('CUSTOMER:', (string) $response->getBody());

        self::assertSame(404, $this->get($app, 'POST', '/missing-template')->getStatusCode());
    }

    public function testPathTraversalAndSymlinkEscapeAreRejected(): void
    {
        file_put_contents($this->tmpDir . '/outside.php', "<?php echo 'OUTSIDE-SECRET';");
        @symlink($this->tmpDir . '/outside.php', $this->publicDir . '/link.php');

        $app = $this->app();

        foreach (['/..%2Foutside', '/%2e%2e/outside', '/shop/..%2F..%2Foutside'] as $path) {
            $response = $this->get($app, 'GET', $path);
            self::assertSame(404, $response->getStatusCode(), $path);
            self::assertStringNotContainsString('OUTSIDE-SECRET', (string) $response->getBody());
        }

        if (is_link($this->publicDir . '/link.php')) {
            $response = $this->get($app, 'GET', '/link');
            self::assertSame(404, $response->getStatusCode());
            self::assertStringNotContainsString('OUTSIDE-SECRET', (string) $response->getBody());
        }
    }

    public function testDisabledConfigAndDefaultPublicPath(): void
    {
        $disabled = $this->app(['staticTemplates' => ['enabled' => false, 'publicPath' => $this->publicDir]]);
        self::assertSame(404, $this->get($disabled, 'GET', '/customer')->getStatusCode());

        // 既定 publicPath = dirname(viewPath) . '/public' ⇒ tmpDir/public
        $default = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [Connection::class => $this->db],
            ],
        );
        self::assertSame('CUSTOMER:none', (string) $this->get($default, 'GET', '/customer')->getBody());
    }

    // ---- superglobals / buffers / context -----------------------------------

    public function testRequestSuperglobalsAreSyncedAndRestored(): void
    {
        $app = $this->app();
        $_GET = ['preset' => 'before'];
        $_SERVER['REQUEST_METHOD'] = 'ORIGINAL';
        $level = ob_get_level();

        $response = $this->get($app, 'GET', '/superglobals?q=hello&preset=fromurl');
        $data = json_decode((string) $response->getBody(), true);

        self::assertSame('hello', $data['q']);
        self::assertSame('fromurl', $data['preset']);
        self::assertSame('GET', $data['method']);
        self::assertSame('/superglobals?q=hello&preset=fromurl', $data['uri']);
        self::assertSame('q=hello&preset=fromurl', $data['query']);

        self::assertSame(['preset' => 'before'], $_GET);
        self::assertSame('ORIGINAL', $_SERVER['REQUEST_METHOD']);
        self::assertSame($level, ob_get_level());
    }

    public function testTemplateExceptionRestoresBuffersAndGlobals(): void
    {
        $app = $this->app(['debug' => false]);
        $_GET = ['keep' => 'me'];
        $level = ob_get_level();

        $response = $this->get($app, 'GET', '/throw');
        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('partial-buffered', (string) $response->getBody());
        self::assertSame($level, ob_get_level());
        self::assertSame(['keep' => 'me'], $_GET);

        // context ended: helpers cannot be used outside a template
        $this->expectException(StaticTemplateException::class);
        createModelObject(['tableName' => 'customers', 'key' => 'id']);
    }

    public function testCreateModelObjectWithoutLoadModelTemplateFails(): void
    {
        $app = $this->app(['debug' => false]);

        $response = $this->get($app, 'GET', '/broken');
        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('never', (string) $response->getBody());
    }

    // ---- model object: query / paging / order -------------------------------

    public function testDefaultLimit25AndOffset(): void
    {
        $app = $this->app();

        $first = $this->getJson($app, '/customers');
        self::assertSame(30, $first['count']);
        self::assertSame(25, $first['limit']);
        self::assertSame(0, $first['offset']);
        self::assertCount(25, $first['ids']);
        self::assertSame(1, $first['ids'][0]);
        self::assertSame(25, $first['ids'][24]);

        $second = $this->getJson($app, '/customers?offset=25');
        self::assertSame(30, $second['count']);
        self::assertSame(25, $second['offset']);
        self::assertSame([26, 27, 28, 29, 30], $second['ids']);

        // negative / non-numeric offsets become 0
        self::assertSame(0, $this->getJson($app, '/customers?offset=-5')['offset']);
        self::assertSame(0, $this->getJson($app, '/customers?offset=abc')['offset']);
    }

    public function testCustomLimitOffsetKeyAndStaticOrderBy(): void
    {
        $app = $this->app();

        $a = $this->getJson($app, '/small');
        self::assertSame(30, $a['count']);
        self::assertSame(2, $a['limit']);
        self::assertSame(0, $a['offset']);
        self::assertSame([30, 29], $a['ids']);

        $b = $this->getJson($app, '/small?start=1');
        self::assertSame(1, $b['offset']);
        self::assertSame([29, 28], $b['ids']);

        // static orderBy assoc (age DESC, id ASC); count is not affected by orderBy
        $sorted = $this->getJson($app, '/sorted');
        self::assertCount(30, $sorted);
        self::assertSame([4, 9, 14, 19, 24, 29], array_column(array_slice($sorted, 0, 6), 'id'));
        self::assertSame(24, $sorted[0]['age']);
    }

    public function testStaticOrderByInvalidDirectionIsAnError(): void
    {
        $app = $this->app(['debug' => false]);
        $response = $this->get($app, 'GET', '/invalid_order');
        self::assertSame(500, $response->getStatusCode());
    }

    public function testQueryConditionsEqualLikeOrNestedInBetween(): void
    {
        $app = $this->app();

        $city = $this->getJson($app, '/customers?city=Tokyo');
        self::assertSame(10, $city['count']);
        self::assertSame([3, 6, 9, 12, 15, 18, 21, 24, 27, 30], $city['ids']);

        // OR + nested LIKE: matches city 'Osaka' (10 rows)
        $or = $this->getJson($app, '/customers?q=Osaka');
        self::assertSame(10, $or['count']);
        self::assertSame(1, $or['ids'][0]);

        $in = $this->getJson($app, '/customers?ids=1,2,3');
        self::assertSame(3, $in['count']);
        self::assertSame([1, 2, 3], $in['ids']);

        // >= condition (age = 20 + id % 5 ⇒ age >= 24 ⇔ id % 5 = 4)
        $minAge = $this->getJson($app, '/customers?min_age=24');
        self::assertSame(6, $minAge['count']);
        self::assertSame([4, 9, 14, 19, 24, 29], $minAge['ids']);
    }

    public function testDynamicSortWhitelistFallbackAndTieBreaker(): void
    {
        $app = $this->app();

        // -created_at → newest first (tie-breaker id ASC appended)
        $desc = $this->getJson($app, '/customers?sort=-created_at');
        self::assertSame(30, $desc['count']);
        self::assertSame(30, $desc['ids'][0]);
        self::assertSame(6, $desc['ids'][24]);

        // +name explicit ASC
        $plus = $this->getJson($app, '/customers?sort=%2Bname');
        self::assertSame(1, $plus['ids'][0]);

        // multi-column: name ASC, -id DESC (names unique → still 1..25)
        $multi = $this->getJson($app, '/customers?sort=name,-id');
        self::assertSame(1, $multi['ids'][0]);

        // tie-breaker: city DESC (Tokyo > Osaka > Nagoya), ties by id ASC
        $tie = $this->getJson($app, '/customers?sort=-city');
        self::assertSame([3, 6, 9, 12, 15, 18, 21, 24, 27, 30], array_slice($tie['ids'], 0, 10));
        // next city group (Osaka) also ordered by id ASC
        self::assertSame([1, 4, 7, 10, 13, 16, 19, 22, 25, 28], array_slice($tie['ids'], 10, 10));

        // disallowed column ignored → static orderBy (id ASC) fallback
        $fallback = $this->getJson($app, '/customers?sort=not_allowed');
        self::assertSame(1, $fallback['ids'][0]);

        // array parameter ignored → static orderBy
        $arrayParam = $this->getJson($app, '/customers?sort%5B%5D=name');
        self::assertSame(1, $arrayParam['ids'][0]);

        // mixed valid/invalid → valid part is used
        $mixed = $this->getJson($app, '/customers?sort=bogus,-city');
        self::assertSame(3, $mixed['ids'][0]);
    }

    public function testCustomSortKeyAndCompositeKeyTieBreaker(): void
    {
        $app = $this->app();

        // custom sortKey: `order` works, `sort` is ignored
        self::assertSame([30, 29, 28, 27, 26], $this->getJson($app, '/sortkey?order=-id'));
        self::assertSame([1, 2, 3, 4, 5], $this->getJson($app, '/sortkey?sort=-id'));

        // composite key (a, b) tie-breaker
        $asc = $this->getJson($app, '/pair?sort=v');
        self::assertSame([[1, 1, 'x'], [1, 2, 'x'], [2, 1, 'x'], [2, 2, 'y']], array_map(
            static fn (array $row): array => [$row[0], $row[1], $row[2]],
            $asc,
        ));

        $desc = $this->getJson($app, '/pair?sort=-v');
        self::assertSame([[2, 2, 'y'], [1, 1, 'x'], [1, 2, 'x'], [2, 1, 'x']], array_map(
            static fn (array $row): array => [$row[0], $row[1], $row[2]],
            $desc,
        ));
        self::assertSame(['a' => 2, 'b' => 2], $desc[0][3]);
    }

    // ---- relations ----------------------------------------------------------

    public function testRelationsAreLazyHasManyWithCompositeKeyFilterAndOrder(): void
    {
        $app = $this->app();
        $data = $this->getJson($app, '/relations');
        self::assertCount(3, $data);

        // customer 1: point > 0 filtered (A excluded), sorted by sort_no ASC
        self::assertSame(1, $data[0]['id']);
        self::assertSame([[3, 'C', 5], [2, 'B', 10]], $data[0]['orders']);
        self::assertTrue($data[0]['orders_cached']);
        self::assertSame(['match1'], $data[0]['notes']); // composite relation (customer_id + city)

        // customer 2: no orders → [] ; notes via composite match
        self::assertSame([], $data[1]['orders']);
        self::assertSame(['other'], $data[1]['notes']);

        // customer 3: orders + empty notes
        self::assertSame([[4, 'D', 7]], $data[2]['orders']);
        self::assertSame([], $data[2]['notes']);
    }

    // ---- unit level: validation / ModelRecord / connection fallback ---------

    public function testRuntimeValidatesTemplateDefinition(): void
    {
        $cases = [
            'missing tableName' => ['key' => 'id'],
            'missing key' => ['tableName' => 'customers'],
            'invalid tableName' => ['tableName' => 'customers; DROP', 'key' => 'id'],
            'invalid key' => ['tableName' => 'customers', 'key' => 'id OR 1'],
            'zero limit' => ['tableName' => 'customers', 'key' => 'id', 'limit' => 0],
            'limit not int' => ['tableName' => 'customers', 'key' => 'id', 'limit' => '10'],
            'invalid sortable' => ['tableName' => 'customers', 'key' => 'id', 'sortable' => ['bad-col']],
            'sortable not list' => ['tableName' => 'customers', 'key' => 'id', 'sortable' => 'id'],
            'invalid orderBy' => ['tableName' => 'customers', 'key' => 'id', 'orderBy' => 'id'],
            'empty sortKey' => ['tableName' => 'customers', 'key' => 'id', 'sortKey' => ''],
            'query not array' => ['tableName' => 'customers', 'key' => 'id', 'query' => 'x'],
            'relation not array' => ['tableName' => 'customers', 'key' => 'id', 'relation' => 'x'],
            'relation missing objectName' => ['tableName' => 'customers', 'key' => 'id', 'relation' => [[
                'tableName' => 'orders', 'key' => 'id', 'relation' => ['customer_id' => 'id'],
            ]]],
            'relation reserved objectName' => ['tableName' => 'customers', 'key' => 'id', 'relation' => [[
                'tableName' => 'orders', 'key' => 'id', 'objectName' => 'getKey', 'relation' => ['customer_id' => 'id'],
            ]]],
            'relation duplicate objectName' => ['tableName' => 'customers', 'key' => 'id', 'relation' => [
                ['tableName' => 'orders', 'key' => 'id', 'objectName' => 'rel', 'relation' => ['customer_id' => 'id']],
                ['tableName' => 'notes', 'key' => 'id', 'objectName' => 'rel', 'relation' => ['customer_id' => 'id']],
            ]],
            'relation empty map' => ['tableName' => 'customers', 'key' => 'id', 'relation' => [[
                'tableName' => 'orders', 'key' => 'id', 'objectName' => 'rel', 'relation' => [],
            ]]],
        ];

        foreach ($cases as $label => $definition) {
            ModelTemplateRuntime::begin($this->db, []);
            $runtime = ModelTemplateRuntime::current();
            $runtime->markLoaded();

            try {
                $runtime->createModelObject($definition);
                self::fail('Expected StaticTemplateException for: ' . $label);
            } catch (StaticTemplateException) {
                self::assertTrue(true);
            } finally {
                ModelTemplateRuntime::end();
            }
        }
    }

    public function testModelRecordAttributeAccessIsReadOnly(): void
    {
        ModelTemplateRuntime::begin($this->db, []);
        ModelTemplateRuntime::current()->markLoaded();
        $obj = ModelTemplateRuntime::current()->createModelObject(['tableName' => 'customers', 'key' => 'id', 'query' => [['=', 'id', 1]]]);
        ModelTemplateRuntime::end();

        $model = $obj['model'][0];
        self::assertSame(1, $model->id);
        self::assertSame('Customer 01', $model['name']);
        self::assertSame('Customer 01', $model->name);
        self::assertNull($model->does_not_exist);
        self::assertFalse(isset($model->does_not_exist));
        self::assertSame(1, $model->getKey());
        self::assertSame(['id' => 1, 'name' => 'Customer 01', 'city' => 'Osaka', 'age' => 21, 'created_at' => '2026-01-01'], $model->toArray());

        $this->expectException(StaticTemplateException::class);
        $model->name = 'changed';
    }

    public function testOrderByListFormatAndHelpersOutsideTemplateThrow(): void
    {
        // orderBy list form = all ASC
        ModelTemplateRuntime::begin($this->db, []);
        ModelTemplateRuntime::current()->markLoaded();
        $obj = ModelTemplateRuntime::current()->createModelObject([
            'tableName' => 'customers',
            'key' => 'id',
            'orderBy' => ['id'],
            'limit' => 2,
        ]);
        ModelTemplateRuntime::end();
        self::assertSame([1, 2], array_map(static fn ($m): int => (int) $m->id, $obj['model']));

        // global helpers outside a template context throw StaticTemplateException
        try {
            loadModelTemplate();
            self::fail('loadModelTemplate() should fail outside a static template');
        } catch (StaticTemplateException) {
            self::assertTrue(true);
        }

        try {
            createModelObject(['tableName' => 'customers', 'key' => 'id']);
            self::fail('createModelObject() should fail outside a static template');
        } catch (StaticTemplateException) {
            self::assertTrue(true);
        }
    }

    public function testActiveRecordHasDbFallbackWhenContainerHasNoConnection(): void
    {
        ActiveRecord::setDb($this->db);

        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'staticTemplates' => ['publicPath' => $this->publicDir],
            ],
        );
        self::assertTrue(ActiveRecord::hasDb());

        $data = $this->getJson($app, '/customers?ids=1');
        self::assertSame(1, $data['count']);
        self::assertSame([1], $data['ids']);
    }
}

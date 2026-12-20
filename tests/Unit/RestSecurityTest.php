<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Oikaze\Cache\ArrayCache;
use Oikaze\Cache\Cache;
use Oikaze\Base\HttpException;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Web\ContentNegotiator;
use Oikaze\Web\CorsMiddleware;
use Oikaze\Web\HttpCache;
use Oikaze\Web\RateLimiterMiddleware;
use Oikaze\Web\SecurityHeadersMiddleware;
use Oikaze\Web\Serializer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M29: REST helpers (Serializer / versioning / paging headers), RateLimiter,
 * CORS, security headers, content negotiation and HTTP caching.
 */
final class RestSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        RateLimiterMiddleware::$fallback = [];
    }

    protected function tearDown(): void
    {
        RateLimiterMiddleware::$fallback = [];
    }

    private function handler(int $status = 200): RequestHandlerInterface
    {
        return new class ($status) implements RequestHandlerInterface {
            public function __construct(private readonly int $status)
            {
            }

            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response($this->status);
            }
        };
    }

    // ---- serializer ----------------------------------------------------------

    /** @return object */
    private function bookModel(): object
    {
        return new class () {
            public function toArray(): array
            {
                return ['id' => 1, 'title' => 'Book A', 'author_id' => 7, 'auth_key' => 'secret'];
            }

            public function getPostCount(): int
            {
                return 42;
            }

            /** @return list<string> */
            public function extraFields(): array
            {
                return ['postCount'];
            }

            public function getPosts(): array
            {
                return [new class () {
                    public function toArray(): array
                    {
                        return ['id' => 3, 'title' => 'Post 3'];
                    }
                }];
            }

            public function getAuthor(): object
            {
                return new class () {
                    public function toArray(): array
                    {
                        return ['id' => 7, 'name' => 'Taro'];
                    }
                };
            }

            public function isRelationPopulated(string $name): bool
            {
                return false;
            }

            public array $__related = [];

            public function __get(string $name): mixed
            {
                if ($name === 'posts') {
                    return [new class () {
                        public function toArray(): array
                        {
                            return ['id' => 3, 'title' => 'Post 3'];
                        }
                    }];
                }

                return null;
            }
        };
    }

    public function testSerializerFieldsAndExclude(): void
    {
        $model = $this->bookModel();

        $whitelisted = new Serializer(['title', 'id']);
        self::assertSame(['id' => 1, 'title' => 'Book A'], $whitelisted->serialize($model));

        $excluded = new Serializer(null, ['auth_key', 'author_id']);
        self::assertSame(['id' => 1, 'title' => 'Book A'], $excluded->serialize($model));

        self::assertSame([['id' => 1, 'title' => 'Book A']], $whitelisted->many([$model]));
        self::assertSame([['id' => 1, 'title' => 'Book A']], $whitelisted->manyArrays([['id' => 1, 'title' => 'Book A']]));
    }

    public function testSerializerExpandAndExtraFields(): void
    {
        $model = $this->bookModel();

        $expanded = new Serializer(null, [], ['author', 'posts'], ['postCount']);
        $data = $expanded->serialize($model);

        self::assertSame(['id' => 7, 'name' => 'Taro'], $data['author']);
        self::assertSame([['id' => 3, 'title' => 'Post 3']], $data['posts']);
        self::assertSame(42, $data['postCount']);
    }

    public function testSerializerFromRequestParameters(): void
    {
        $request = new ServerRequest(
            'GET',
            '/api/v1/notes?fields=title,auth_key&exclude=auth_key&expand=author&extra-fields=postCount',
        );

        $data = Serializer::forRequest($request)->serialize($this->bookModel());

        self::assertSame(['title' => 'Book A', 'postCount' => 42, 'author' => ['id' => 7, 'name' => 'Taro']], $data);
    }

    /** 監査修正: extra-fields はモデル宣言(extraFields())に限り、任意メソッド(delete/save)は呼べない */
    public function testSerializerCannotInvokeArbitraryMethods(): void
    {
        $model = new class () {
            public bool $deleteCalled = false;

            public function toArray(): array
            {
                return ['id' => 1];
            }

            public function delete(): bool
            {
                $this->deleteCalled = true;

                return true;
            }
        };

        $data = (new Serializer(null, [], [], ['delete', 'toArray']))->serialize($model);
        self::assertFalse($model->deleteCalled, 'extra-fields must never invoke arbitrary model methods');
        self::assertSame(['id' => 1], $data);
    }

    /** 監査修正: expand はマジック属性読み出しを迂回できない(AR __get の属性直読みを塞ぐ) */
    public function testSerializerExpandCannotReadArbitraryAttributes(): void
    {
        $model = new class () {
            public function toArray(): array
            {
                return ['id' => 1]; // the resource whitelist has no secrets
            }

            // simulates AR magic attribute access (any attribute is reachable)
            public function __get(string $name): mixed
            {
                return $name === 'auth_key' ? 'SECRET' : null;
            }
        };

        $data = (new Serializer(null, [], ['auth_key', 'password_hash']))->serialize($model);
        self::assertArrayNotHasKey('auth_key', $data);
        self::assertArrayNotHasKey('password_hash', $data);
        self::assertSame(['id' => 1], $data);
    }

    public function testSerializerWithBaseResource(): void
    {
        $model = new class () {
            public function toArray(): array
            {
                return ['id' => 1, 'title' => 'internal only'];
            }
        };
        $data = (new Serializer(null, [], baseResource: TestBaseResource::class))->serialize($model);
        self::assertSame(['id' => 1, 'title' => 'internal only (safe)'], $data);

        // the base resource is also used for nested (expand) values
        $expanded = (new Serializer(null, [], ['author'], baseResource: TestBaseResource::class))->serialize($this->bookModel());
        self::assertSame(['id' => 7, 'name' => 'Taro (safe)'], $expanded['author']);
    }

    // ---- api versioning ------------------------------------------------------

    public function testApiVersionFromHeaders(): void
    {
        $v2 = new ServerRequest('GET', '/api/v2/notes', ['Accept-Version' => 'V2']);
        self::assertSame('v2', \Oikaze\Web\ApiVersion::resolve($v2, ['v1', 'v2'], 'v1'));

        $media = new ServerRequest('GET', '/api/notes', ['Accept' => 'application/vnd.oikaze.v3+json']);
        self::assertSame('v3', \Oikaze\Web\ApiVersion::candidate($media));

        $query = new ServerRequest('GET', '/api/notes?version=v9');
        self::assertSame('v9', \Oikaze\Web\ApiVersion::candidate($query));
    }

    public function testApiVersionDefaultsAndRejects(): void
    {
        $plain = new ServerRequest('GET', '/api/notes');
        self::assertSame('v1', \Oikaze\Web\ApiVersion::resolve($plain, ['v1', 'v2'], 'v1'));

        $bad = new ServerRequest('GET', '/api/notes', ['Accept-Version' => 'v9']);
        try {
            \Oikaze\Web\ApiVersion::resolve($bad, ['v1']);
            self::fail('Unsupported versions must be rejected.');
        } catch (HttpException $e) {
            self::assertSame(406, $e->statusCode);
        }
    }

    // ---- rate limiter ----------------------------------------------------------

    public function testRateLimiterFallsBackAndSends429(): void
    {
        $middleware = new RateLimiterMiddleware([
            'limit' => 2,
            'windowSeconds' => 60,
            'bucket' => 'test',
        ]);
        $request = new ServerRequest('GET', '/api', ['X-Forwarded-For' => 'does-not-matter'], null, '1.1', ['REMOTE_ADDR' => '203.0.113.7']);

        $response = $middleware->process($request, $this->handler());
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('2', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('1', $response->getHeaderLine('X-RateLimit-Remaining'));

        $middleware->process($request, $this->handler());
        $throttled = $middleware->process($request, $this->handler());

        self::assertSame(429, $throttled->getStatusCode());
        self::assertGreaterThan(0, (int) $throttled->getHeaderLine('Retry-After'));
        self::assertSame('0', $throttled->getHeaderLine('X-RateLimit-Remaining'));
        self::assertStringContainsString('Too Many Requests', (string) $throttled->getBody());
    }

    public function testRateLimiterWithCacheBackend(): void
    {
        $middleware = new RateLimiterMiddleware([
            'limit' => 1,
            'windowSeconds' => 60,
            'bucket' => 'login',
            'cache' => new Cache(new ArrayCache()),
        ]);
        $request = new ServerRequest('POST', '/login', [], null, '1.1', ['REMOTE_ADDR' => '198.51.100.2']);

        self::assertSame(200, $middleware->process($request, $this->handler())->getStatusCode());
        self::assertSame(429, $middleware->process($request, $this->handler())->getStatusCode());

        // other identities keep their own window
        $other = new ServerRequest('POST', '/login', [], null, '1.1', ['REMOTE_ADDR' => '198.51.100.3']);
        self::assertSame(200, $middleware->process($other, $this->handler())->getStatusCode());
    }

    public function testRateLimiterExceptPaths(): void
    {
        $middleware = new RateLimiterMiddleware(['limit' => 1, 'bucket' => 'open', 'except' => ['/health/']]);
        $request = new ServerRequest('GET', '/health/live', [], null, '1.1', ['REMOTE_ADDR' => '10.0.0.1']);

        self::assertSame(200, $middleware->process($request, $this->handler())->getStatusCode());
        self::assertSame(200, $middleware->process($request, $this->handler())->getStatusCode());
    }

    // ---- CORS -----------------------------------------------------------------

    public function testCorsPreflight(): void
    {
        $middleware = new CorsMiddleware([
            'allowedOrigins' => ['https://spa.example.com'],
            'allowCredentials' => true,
            'maxAge' => 86400,
        ]);        $request = new ServerRequest('OPTIONS', '/api/notes', [
            'Origin' => 'https://spa.example.com',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'X-CSRF-Token, Content-Type',
        ]);

        $response = $middleware->process($request, $this->handler());
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
        self::assertSame('https://spa.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertSame('true', $response->getHeaderLine('Access-Control-Allow-Credentials'));
        self::assertSame('86400', $response->getHeaderLine('Access-Control-Max-Age'));
        self::assertSame('X-CSRF-Token, Content-Type', $response->getHeaderLine('Access-Control-Allow-Headers'));
        self::assertStringContainsString('POST', $response->getHeaderLine('Access-Control-Allow-Methods'));

        // disallowed origin → 403 with no CORS headers
        $foreign = $request->withHeader('Origin', 'https://evil.example.net');
        $denied = $middleware->process($foreign, $this->handler());
        self::assertSame(403, $denied->getStatusCode());
        self::assertFalse($denied->hasHeader('Access-Control-Allow-Origin'));
    }

    public function testCorsPlainRequestHeaders(): void
    {
        $middleware = new CorsMiddleware();
        $request = new ServerRequest('GET', '/api/notes', ['Origin' => 'https://any.example.org']);
        $response = $middleware->process($request, $this->handler());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('*', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    /** 監査修正: ['*'] + credentials の組み合わせは設定ミスとして例外にする */
    public function testCorsWildcardWithCredentialsthrows(): void
    {
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        $middleware = new CorsMiddleware([
            'allowedOrigins' => ['*'],
            'allowCredentials' => true,
        ]);
        $middleware->process(
            new ServerRequest('GET', '/api/notes', ['Origin' => 'https://evil.example.org']),
            $this->handler(),
        );
    }

    // ---- security headers ---------------------------------------------------------

    public function testSecurityHeadersAddedAndPreserved(): void
    {
        $middleware = new SecurityHeadersMiddleware();
        $response = $middleware->process(new ServerRequest('GET', '/'), $this->handler());

        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertSame('strict-origin-when-cross-origin', $response->getHeaderLine('Referrer-Policy'));

        $custom = new SecurityHeadersMiddleware([
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'self'",
            'X-Custom-Off' => null,   // unknown defaults are removable by config shape
        ]);
        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return (new \Nyholm\Psr7\Response(200))->withHeader('X-Frame-Options', 'SAMEORIGIN');
            }
        };
        $response = $custom->process(new ServerRequest('GET', '/'), $handler);
        self::assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options')); // kept, not overwritten
        self::assertSame("default-src 'self'", $response->getHeaderLine('Content-Security-Policy'));
    }

    // ---- content negotiation ---------------------------------------------------------

    public function testContentNegotiation(): void
    {
        $jsonFirst = new ServerRequest('GET', '/', ['Accept' => 'application/json, text/html;q=0.8']);
        self::assertSame('json', ContentNegotiator::pick($jsonFirst, ['json', 'html']));

        $htmlPreferred = new ServerRequest('GET', '/', ['Accept' => 'text/html;q=0.9, application/json;q=0.7']);
        self::assertSame('html', ContentNegotiator::pick($htmlPreferred, ['json', 'html']));

        $unsupported = new ServerRequest('GET', '/', ['Accept' => 'application/pdf']);
        self::assertNull(ContentNegotiator::pick($unsupported, ['json', 'html'], null, false));

        $missing = new ServerRequest('GET', '/');
        self::assertSame('json', ContentNegotiator::pick($missing, ['html', 'json'], 'json'));

        $any = new ServerRequest('GET', '/', ['Accept' => '*/*;q=0.1']);
        self::assertSame('json', ContentNegotiator::pick($any, ['json', 'html']));

        self::assertSame('text/html', ContentNegotiator::typeOf('html'));
    }

    // ---- HTTP caching -----------------------------------------------------------------

    public function testHttpCacheEtag304(): void
    {
        $etag = HttpCache::etag('payload');
        self::assertMatchesRegularExpression('/^"[a-f0-9]{32}"$/', $etag);

        $matching = new ServerRequest('GET', '/report', ['If-None-Match' => $etag]);
        self::assertTrue(HttpCache::notModified($matching, $etag));
        self::assertSame(304, HttpCache::notModifiedResponse()->getStatusCode());

        $weak = new ServerRequest('GET', '/report', ['If-None-Match' => 'W/' . $etag]);
        self::assertTrue(HttpCache::notModified($weak, $etag));

        $other = new ServerRequest('GET', '/report', ['If-None-Match' => '"different"']);
        self::assertFalse(HttpCache::notModified($other, $etag));

        $validator = HttpCache::withValidators(new Response(200), $etag, new \DateTimeImmutable('2026-12-20T00:00:00Z'));
        self::assertSame($etag, $validator->getHeaderLine('ETag'));
        self::assertSame('Sun, 20 Dec 2026 00:00:00 GMT', $validator->getHeaderLine('Last-Modified'));

        $since = new ServerRequest('GET', '/report', ['If-Modified-Since' => 'Mon, 21 Dec 2026 00:00:00 GMT']);
        self::assertTrue(HttpCache::notModified($since, null, new \DateTimeImmutable('2026-12-20T00:00:00Z')));
        $older = new ServerRequest('GET', '/report', ['If-Modified-Since' => 'Fri, 18 Dec 2026 00:00:00 GMT']);
        self::assertFalse(HttpCache::notModified($older, null, new \DateTimeImmutable('2026-12-20T00:00:00Z')));
    }

    // ---- generated REST integration (E2E) ---------------------------------------------

    public function testGeneratedApiWithSerializerAndPagingHeaders(): void
    {
        $hash = 'm29' . bin2hex(random_bytes(4));
        $db = new Connection(['dsn' => 'sqlite:' . sys_get_temp_dir() . "/{$hash}.sqlite"]);
        (new Migrator($db, __DIR__ . '/../migrations/'))->up();
        \Oikaze\Db\ActiveRecord::setDb($db);

        $tmpDir = sys_get_temp_dir() . '/' . $hash;
        $namespace = "Oikaze\\Tests\\Tmp\\{$hash}";

        (new \Oikaze\Soyokaze\ModelGenerator($db, $namespace . '\models', $tmpDir . '/models'))->generate('messages')->write();
        require $tmpDir . '/models/Message.php';
        $modelClass = $namespace . '\models\Message';

        foreach ((new \Oikaze\Soyokaze\ApiGenerator($db, $tmpDir . '/controllers/api', $tmpDir . '/docs', $namespace . '\controllers\api', '/api/v1', noAuth: true))
            ->generate($modelClass) as $file) {
            self::assertTrue($file->write());
        }
        require $tmpDir . '/controllers/api/MessagesController.php';
        require $tmpDir . '/controllers/api/MessageResource.php';

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $namespace . '\controllers',
            config: [
                'viewPath' => $tmpDir . '/views',
                'components' => [
                    \Oikaze\Db\Connection::class => $db,
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => $namespace . '\controllers',
                        'pathPrefixes' => ['/api/v1' => $namespace . '\controllers\api'],
                    ],
                ],
            ],
        );

        $created = [];
        for ($i = 1; $i <= 3; $i++) {
            $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/api/v1/messages',
                ['Accept' => 'application/json'],
                [],
                ['author' => "author-{$i}", 'body' => "body-{$i}"],
            ));
            $created[] = $i;
        }

        $list = $app->handle(\Oikaze\Web\RequestFactory::create('GET', '/api/v1/messages?per-page=2&page=1'));
        self::assertSame(200, $list->getStatusCode(), (string) $list->getBody());
        self::assertSame('3', $list->getHeaderLine('X-Total-Count'));
        $link = $list->getHeaderLine('Link');
        self::assertStringContainsString('rel="next"', $link);
        self::assertStringContainsString('rel="last"', $link);
        self::assertStringNotContainsString('rel="prev"', $link);
        $body = json_decode((string) $list->getBody(), true);
        self::assertCount(2, $body['items']);
        self::assertSame(['id', 'author', 'body', 'created_at'], array_keys($body['items'][0]));

        // serializer driven filtering
        $narrow = $app->handle(\Oikaze\Web\RequestFactory::create(
            'GET',
            '/api/v1/messages?fields=author',
        ));
        self::assertSame(200, $narrow->getStatusCode(), (string) $narrow->getBody());
        $narrowBody = json_decode((string) $narrow->getBody(), true);
        self::assertSame(['author'], array_keys($narrowBody['items'][0]));
        self::assertSame('author-3', $narrowBody['items'][0]['author']);
    }
}

final class TestBaseResource
{
    /** @return array<string, mixed> */
    public static function toArray(object $item): array
    {
        $base = $item->toArray();

        return array_map(static fn (mixed $value): mixed => is_string($value) ? $value . ' (safe)' : $value, $base);
    }
}

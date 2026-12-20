<?php

declare(strict_types=1);

namespace Oikaze\Testing;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\User as AuthUser;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Session\ArraySession;
use Oikaze\Web\Session\SessionStoreInterface;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Psr\Http\Message\ResponseInterface;

/**
 * Testing support base class (M41). Extends normal PHPUnit with HTTP and
 * persistence helpers:
 *
 *   final class MyTest extends \Oikaze\Testing\TestCase
 *   {
 *       protected function setUp(): void
 *       {
 *           $this->useDb(new Connection(['dsn' => 'sqlite::memory:']));
 *           $this->runApp([
 *               'middlewares' => [SessionMiddleware::class, CsrfMiddleware::class],
 *           ]);
 *       }
 *
 *       public function testHome(): void
 *       {
 *           $this->actingAs($identity);
 *           $response = $this->post('/messages/create', ['title' => 'x']);
 *           $this->assertStatus($response, 201);
 *           $this->assertSee($response, 'created');
 *           $this->assertDatabaseHas('messages', ['title' => 'x']);
 *       }
 *   }
 *
 * Fake components: `fakeMail()` swaps MailerInterface, `fakeQueue()` gives a
 * queue driver to pass to Worker/Pusher (or swap into the container).
 */
abstract class TestCase extends PHPUnitTestCase
{
    public ?Application $app = null;

    protected ?Connection $connection = null;

    protected ?ArraySession $session = null;

    /** @var list<array{0: string, 1: object|null}> recorded swaps (restored in tearDown) */
    private array $swaps = [];

    protected function tearDown(): void
    {
        foreach (array_reverse($this->swaps) as [$id, $previous]) {
            if ($previous !== null && $this->app !== null) {
                $this->app->container->set($id, $previous);
            }
        }
        $this->swaps = [];

        $this->session = null;
        $this->connection = null;
        $this->app = null;

        parent::tearDown();
    }

    // ---- app / db wiring -------------------------------------------------------

    /**
     * Boots the web application (ArraySession registered for Session::class,
     * override with the config array).
     *
     * @param array<string, mixed> $config
     */
    protected function runApp(array $config = [], string $controllerNamespace = 'app\\controllers'): Application
    {
        $this->session = new ArraySession();
        $components = [\Oikaze\Web\Session\Session::class => $this->session];
        foreach ((array) ($config['components'] ?? []) as $id => $definition) {
            $components[(string) $id] = $definition;
        }
        $config['components'] = $components;
        $config['envPath'] = false;

        $this->app = new Application($controllerNamespace, config: $config);

        return $this->app;
    }

    /** Registers the test connection (and the ActiveRecord default). */
    protected function useDb(Connection $connection): Connection
    {
        $this->connection = $connection;
        ActiveRecord::setDb($connection);

        return $connection;
    }

    // ---- HTTP helpers -------------------------------------------------------------

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $query
     */
    protected function get(string $uri, array $headers = [], array $query = []): ResponseInterface
    {
        return $this->call('GET', $uri, $headers, [], $query);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    protected function post(string $uri, array $body = [], array $headers = []): ResponseInterface
    {
        return $this->call('POST', $uri, $headers, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    protected function put(string $uri, array $body = [], array $headers = []): ResponseInterface
    {
        return $this->call('PUT', $uri, $headers, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    protected function patch(string $uri, array $body = [], array $headers = []): ResponseInterface
    {
        return $this->call('PATCH', $uri, $headers, $body);
    }

    /**
     * @param array<string, string> $headers
     */
    protected function delete(string $uri, array $headers = []): ResponseInterface
    {
        return $this->call('DELETE', $uri, $headers);
    }

    /**
     * JSON request: raw body + parsed body both carry the data.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    protected function postJson(string $uri, array $data, array $headers = []): ResponseInterface
    {
        return $this->sendJson('POST', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    protected function putJson(string $uri, array $data, array $headers = []): ResponseInterface
    {
        return $this->sendJson('PUT', $uri, $data, $headers);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $body
     * @param array<string, string> $query
     */
    protected function call(
        string $method,
        string $uri,
        array $headers = [],
        array $body = [],
        array $query = [],
        string $rawBody = '',
    ): ResponseInterface {
        $app = $this->requireApp();

        return $app->handle(
            RequestFactory::create($method, $uri, $headers, $query, $body, $rawBody),
        );
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    private function sendJson(string $method, string $uri, array $data, array $headers): ResponseInterface
    {
        return $this->call(
            $method,
            $uri,
            ['Content-Type' => 'application/json', 'Accept' => 'application/json'] + $headers,
            $data,
            [],
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    // ---- auth ---------------------------------------------------------------------

    /**
     * Logs an identity in for the following requests. Requires
     * SessionMiddleware (and the ArraySession that runApp() registers).
     */
    protected function actingAs(IdentityInterface $identity): static
    {
        $app = $this->requireApp();
        $session = $this->session ?? throw new \RuntimeException('actingAs() requires runApp() (ArraySession).');
        $user = $app->container->get(AuthUser::class);
        $user->setSession($session);
        $user->identityClass = get_class($identity); // resolve ids with the identity's own class
        $session->set(AuthUser::SESSION_KEY, $identity->getId());
        // register in the container so SessionMiddleware wires it as the 'user' attribute
        $this->swap(AuthUser::class, $user);

        return $this;
    }

    protected function session(): ?SessionStoreInterface
    {
        return $this->session;
    }

    // ---- fakes / container ----------------------------------------------------------

    /** Swaps MailerInterface for a FakeMailer and returns it. */
    protected function fakeMail(): FakeMailer
    {
        $fake = new FakeMailer();
        $this->swap(\Oikaze\Mail\MailerInterface::class, $fake);

        return $fake;
    }

    /** Swaps QueueDriverInterface for a FakeQueue (containers using the driver). */
    protected function fakeQueue(): FakeQueue
    {
        $fake = new FakeQueue();
        $this->swap(\Oikaze\Queue\QueueDriverInterface::class, $fake);

        return $fake;
    }

    /** Registers a shared instance in the container (restored in tearDown). */
    protected function swap(string $id, object $instance): void
    {
        $app = $this->requireApp();
        $previous = $app->container->hasDefinition($id)
            ? $app->container->get($id)
            : null;
        $this->swaps[] = [$id, $previous];
        $app->container->set($id, $instance);
    }

    // ---- response assertions -----------------------------------------------------------

    protected function assertStatus(ResponseInterface $response, int $status, string $message = ''): void
    {
        PHPUnitTestCase::assertSame(
            $status,
            $response->getStatusCode(),
            $message !== '' ? $message : 'Unexpected status. Body: ' . (string) $response->getBody(),
        );
    }

    protected function assertSee(ResponseInterface $response, string $needle, string $message = ''): void
    {
        PHPUnitTestCase::assertStringContainsString($needle, (string) $response->getBody(), $message);
    }

    /**
     * @param list<string> $needles
     */
    protected function assertSeeInOrder(ResponseInterface $response, array $needles, string $message = ''): void
    {
        $body = (string) $response->getBody();
        $offset = 0;
        foreach ($needles as $needle) {
            $position = strpos($body, $needle, $offset);
            if ($position === false) {
                PHPUnitTestCase::fail(($message !== '' ? $message . ' — ' : '')
                    . 'Did not see ' . json_encode($needle) . ' in order. Body: ' . $body);
            }
            $offset = $position + strlen($needle);
        }

        PHPUnitTestCase::assertGreaterThan(0, $offset);
    }

    /** Dot-path check on a JSON response: `assertJsonPath($r, 'items.0.title', 'x')`. */
    protected function assertJsonPath(ResponseInterface $response, string $path, mixed $expected): void
    {
        $data = json_decode((string) $response->getBody(), true);
        PHPUnitTestCase::assertIsArray($data, 'Response body is not JSON: ' . (string) $response->getBody());

        $current = $data;
        foreach (explode('.', $path) as $segment) {
            PHPUnitTestCase::assertArrayHasKey($segment, (array) $current, 'Missing JSON path "' . $path . '".');
            $current = $current[$segment] ?? null;
        }

        PHPUnitTestCase::assertSame($expected, $current, 'JSON path "' . $path . '" mismatch.');
    }

    // ---- database assertions --------------------------------------------------------------

    /**
     * @param array<string, mixed> $conditions
     */
    protected function assertDatabaseHas(string $table, array $conditions): void
    {
        $connection = $this->requireDb();
        PHPUnitTestCase::assertGreaterThan(
            0,
            $connection->createQuery()->from($table)->where($conditions)->count(),
            'Expected rows in "' . $table . '" matching ' . json_encode($conditions) . '.',
        );
    }

    /**
     * @param array<string, mixed> $conditions
     */
    protected function assertDatabaseMissing(string $table, array $conditions): void
    {
        $connection = $this->requireDb();
        PHPUnitTestCase::assertSame(
            0,
            $connection->createQuery()->from($table)->where($conditions)->count(),
            'Did not expect rows in "' . $table . '" matching ' . json_encode($conditions) . '.',
        );
    }

    protected function assertDatabaseCount(string $table, int $expected): void
    {
        $connection = $this->requireDb();
        PHPUnitTestCase::assertSame(
            $expected,
            $connection->createQuery()->from($table)->count(),
            'Row count mismatch for "' . $table . '".',
        );
    }

    // ---- internals ----------------------------------------------------------------------

    private function requireApp(): Application
    {
        $app = $this->app;
        if ($app === null) {
            throw new \RuntimeException('Call runApp() in setUp() before using HTTP helpers.');
        }

        return $app;
    }

    private function requireDb(): Connection
    {
        $connection = $this->connection;
        if ($connection === null) {
            PHPUnitTestCase::fail('Connect a database with $this->useDb() before database assertions.');
        }

        return $connection;
    }
}

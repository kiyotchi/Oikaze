<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Session\Session;
use Oikaze\Web\SessionMiddleware;
use PHPUnit\Framework\TestCase;

/**
 * M62 acceptance: GET the grid with editOnGrid columns, then save through
 * POST /grid-messages/update (CsrfMiddleware + GridEditTrait) and see the
 * change on the list.
 */
final class GridEditFlowTest extends TestCase
{
    private Connection $db;

    private Application $app;

    protected function setUp(): void
    {
        $this->db = new Connection(['dsn' => 'sqlite::memory:']);
        ActiveRecord::setDb($this->db);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
        $this->app = $this->app();

        $message = new Message();
        $message->load(['author' => 'Taro', 'body' => 'Old body']);
        $message->save();
    }

    private function app(): Application
    {
        return new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'layout' => 'test',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
                'middlewares' => [
                    SessionMiddleware::class,
                    \Oikaze\Web\CsrfMiddleware::class,
                ],
            ],
        );
    }

    private function handle(string $method, string $path, array $body = [], array $headers = []): \Psr\Http\Message\ResponseInterface
    {
        return $this->app->handle(RequestFactory::create($method, $path, $headers, [], $body));
    }

    private function csrfToken(): string
    {
        // GET seeds the session token (verified by CsrfMiddleware on unsafe methods)
        $this->handle('GET', '/grid-messages');

        return (string) $this->app->container->get(Session::class)->get('__csrf');
    }

    public function testIndexRendersEditableCells(): void
    {
        $response = $this->handle('GET', '/grid-messages');

        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringContainsString('data-edit-attribute="author"', $body);
        self::assertStringContainsString('data-edit-input="textarea"', $body);
        self::assertStringContainsString('data-edit-csrf=', $body);
    }

    public function testSaveThroughUpdateEndpointUpdatesAndListReflects(): void
    {
        $message = new Message();
        $message->load(['author' => 'Taro', 'body' => 'Old body']);
        $message->save();
        $id = (int) $message->getAttribute('id');
        $token = $this->csrfToken();

        $response = $this->handle('POST', '/grid-messages/update', [
            '_csrf' => $token,
            'id' => $id,
            'author' => 'Jiro',
        ]);

        self::assertSame(200, $response->getStatusCode());
        $payload = (string) $response->getBody();
        self::assertStringContainsString('"ok":true', $payload);
        self::assertStringContainsString('"attribute":"author"', $payload);

        $row = $this->db->createQuery()->select('*')->from('messages')->where(['id' => $id])->one();
        self::assertSame('Jiro', $row['author']);
        self::assertSame('Old body', $row['body']);

        // the list picks the change up on the next GET
        $body = (string) $this->handle('GET', '/grid-messages')->getBody();
        self::assertStringContainsString('data-edit-value="Jiro"', $body);
    }

    public function testUpdateWithoutCsrfTokenIsRejected(): void
    {
        $message = new Message();
        $message->load(['author' => 'Taro', 'body' => 'Keep']);
        $message->save();
        $id = (int) $message->getAttribute('id');

        $response = $this->handle('POST', '/grid-messages/update', [
            'id' => $id,
            'author' => 'Hacker',
        ]);

        self::assertSame(403, $response->getStatusCode());
        $row = $this->db->createQuery()->select('*')->from('messages')->where(['id' => $id])->one();
        self::assertSame('Taro', $row['author']);
    }
}

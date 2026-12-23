<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Base\HttpException;
use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\Tests\Support\Models\Revision;
use Oikaze\Web\GridEditTrait;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * M62: grid-edit modal save endpoint (GridEditTrait) — direct unit coverage
 * of the status contract (the middleware/CSRF layer is covered by the
 * functional e2e).
 */
final class GridEditTraitTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(['dsn' => 'sqlite::memory:']);
        ActiveRecord::setDb($this->connection);
        (new Migrator($this->connection, __DIR__ . '/../migrations/'))->up();
    }

    /** @param array<string, mixed> $body */
    private function request(array $body, string $method = 'POST'): ServerRequest
    {
        return (new ServerRequest($method, '/messages/update'))->withParsedBody($body);
    }

    private function seedMessage(): int
    {
        $message = new Message();
        $message->load(['author' => 'Taro', 'body' => 'Original', 'created_at' => '2026-12-23 10:00:00']);
        $message->save();

        return (int) $message->getAttribute('id');
    }

    private function jsonBody(ResponseInterface $response): array
    {
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        /** @var array<string, mixed> $decoded */
        $decoded = (array) json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    // ---- happy path ----------------------------------------------------------------

    public function testPlainSaveUpdatesOnlyWhitelistedPostedAttribute(): void
    {
        $id = $this->seedMessage();
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $response = $handler->run(
            $this->request(['id' => $id, 'author' => 'Jiro', 'unrelated' => 'x']),
            Message::class,
            ['author', 'body'],
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['ok' => true, 'id' => $id, 'attribute' => 'author', 'value' => 'Jiro'],
            $this->jsonBody($response),
        );

        $row = $this->connection->createQuery()->select('*')->from('messages')->one();
        self::assertSame('Jiro', $row['author']);
        self::assertSame('Original', $row['body']); // dirty update: untouched column stays
    }

    public function testNestedFormNameBodyIsAccepted(): void
    {
        $id = $this->seedMessage();
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $response = $handler->run(
            $this->request(['id' => $id, 'Message' => ['body' => 'Updated']]),
            Message::class,
            ['author', 'body'],
        );

        self::assertSame(200, $response->getStatusCode());
        $row = $this->connection->createQuery()->select('*')->from('messages')->one();
        self::assertSame('Updated', $row['body']);
        self::assertSame('Taro', $row['author']);
    }

    // ---- failures ------------------------------------------------------------------

    public function testValidationErrorsReturn422WithoutSaving(): void
    {
        $id = $this->seedMessage();
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $response = $handler->run(
            $this->request(['id' => $id, 'author' => '']),
            Message::class,
            ['author', 'body'],
        );

        self::assertSame(422, $response->getStatusCode());
        $payload = $this->jsonBody($response);
        self::assertFalse($payload['ok']);
        self::assertArrayHasKey('author', $payload['errors']);

        $row = $this->connection->createQuery()->select('*')->from('messages')->one();
        self::assertSame('Taro', $row['author']); // unchanged
    }

    public function testAttributeOutsideWhitelistYields400(): void
    {
        $id = $this->seedMessage();
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $response = $handler->run(
            $this->request(['id' => $id, 'body' => 'Updated']),
            Message::class,
            ['author'], // body is not editable
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            'Original',
            (string) $this->connection->createQuery()->select('body')->from('messages')->scalar(),
        );
    }

    public function testNonPostReturns405(): void
    {
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $thrown = null;
        try {
            $handler->run($this->request(['id' => 1], 'GET'), Message::class, ['author']);
        } catch (HttpException $exception) {
            $thrown = $exception;
        }
        self::assertNotNull($thrown);
        self::assertSame(405, $thrown->statusCode);
    }

    public function testUnknownIdReturns404(): void
    {
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        try {
            $handler->run($this->request(['id' => 99, 'author' => 'X']), Message::class, ['author']);
            self::fail('Expected HttpException(404)');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode);
        }
    }

    public function testGridEditAttributesFromColumnsDerivesWhitelist(): void
    {
        $handler = new class {
            use GridEditTrait;

            /** @param list<array<string, mixed>> $columns @return list<string> */
            public function derive(array $columns): array
            {
                return $this->gridEditAttributesFromColumns($columns);
            }
        };

        self::assertSame(
            ['author', 'status'],
            $handler->derive([
                ['attribute' => 'id'],
                ['attribute' => 'author', 'editOnGrid' => true],
                ['attribute' => 'status', 'editOnGrid' => true, 'editItems' => ['a' => 'A']],
                ['attribute' => 'hidden', 'editOnGrid' => false],
                ['label' => 'x', 'editOnGrid' => true], // attribute 無しは除外
                ['class' => 'actions'],
            ]),
        );
        self::assertSame([], $handler->derive([['attribute' => 'author']]));
    }

    public function testNullRequestReturnsNull(): void
    {
        $handler = new class {
            use GridEditTrait;

            public function run(
                ?ServerRequestInterface $request,
                ?string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        self::assertNull($handler->run(null, null, []));
    }

    public function testNonActiveRecordModelClassThrows(): void
    {
        $handler = new class {
            use GridEditTrait;

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };

        $this->expectException(InvalidConfigException::class);
        $handler->run($this->request(['id' => 1]), \stdClass::class, []);
    }

    public function testGridEditBeforeSaveHookCanShortCircuit(): void
    {
        $id = $this->seedMessage();
        $handler = new class {
            use GridEditTrait;

            public ?ResponseInterface $answer = null;

            protected function gridEditBeforeSave(ActiveRecord $item): ?ResponseInterface
            {
                return $this->answer;
            }

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };
        $handler->answer = (new \Nyholm\Psr7\Response(403, [], '{"ok":false,"error":"forbidden"}'))
            ->withHeader('Content-Type', 'application/json; charset=UTF-8');

        $response = $handler->run(
            $this->request(['id' => $id, 'author' => 'Jiro']),
            Message::class,
            ['author'],
        );

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(
            'Taro',
            (string) $this->connection->createQuery()->select('author')->from('messages')->scalar(),
        );
    }

    public function testOptimisticLockConflictReturns409(): void
    {
        $revision = new Revision();
        $revision->load(['label' => 'v1']);
        $revision->save();
        $id = (int) $revision->getAttribute('id');

        // competing update between findOne and save → real StaleObjectException
        $handler = new class {
            use GridEditTrait;

            public Connection $db;

            protected function gridEditBeforeSave(ActiveRecord $item): ?ResponseInterface
            {
                $this->db->createCommand()->setSql('UPDATE revisions SET version = version + 5 WHERE id = :id')
                    ->bindValues([':id' => (int) $item->getAttribute('id')])
                    ->execute();

                return null;
            }

            public function run(
                ServerRequestInterface $request,
                string $modelClass,
                array $allowed,
            ): ?ResponseInterface {
                return $this->gridEditUpdate($request, $modelClass, $allowed);
            }
        };
        $handler->db = $this->connection;

        $response = $handler->run(
            $this->request(['id' => $id, 'Revision' => ['label' => 'v2']]),
            Revision::class,
            ['label'],
        );

        self::assertSame(409, $response->getStatusCode());
        $payload = $this->jsonBody($response);
        self::assertFalse($payload['ok']);
        self::assertArrayHasKey('error', $payload);
    }
}

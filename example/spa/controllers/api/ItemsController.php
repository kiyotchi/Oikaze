<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace SpaDemo\controllers\api;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Demo REST API backed by a fixed array (DB-less).
 *
 *   GET  /api/v1/items      list
 *   GET  /api/v1/items/{id} detail (404 when missing — SPA must NOT absorb it)
 *   POST /api/v1/items      create — CSRF required: X-CSRF-Token (boot token)
 */
final class ItemsController extends Controller implements RestController
{
    /** @var list<array{id: int, title: string, body: string}> fixed demo data */
    private array $items = [
        ['id' => 1, 'title' => 'First item', 'body' => 'Stored in a fixed demo array.'],
        ['id' => 2, 'title' => 'Second item', 'body' => 'POST adds rows in memory only.'],
        ['id' => 3, 'title' => 'Third item', 'body' => 'Deep-link /items/2 is served by the SPA shell.'],
    ];

    private int $nextId = 4;

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson(['items' => $this->items]);
    }

    public function actionView(int $id): \Psr\Http\Message\ResponseInterface
    {
        foreach ($this->items as $item) {
            if ($item['id'] === $id) {
                return $this->asJson($item);
            }
        }

        return $this->asJson(['title' => 'Not Found', 'status' => 404], 404);
    }

    public function actionCreate(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $this->assertCsrf($request);

        $body = is_array($request?->getParsedBody() ?? null)
            ? (array) $request->getParsedBody()
            : (array) json_decode((string) ($request?->getBody() ?? ''), true);
        $title = trim((string) ($body['title'] ?? ''));
        $text = trim((string) ($body['body'] ?? ''));
        if ($title === '') {
            return $this->asJson(['title' => 'Validation failed', 'status' => 422, 'errors' => ['title' => ['Title is required.']]], 422);
        }

        $item = ['id' => $this->nextId++, 'title' => $title, 'body' => $text];
        $this->items[] = $item;

        return $this->asJson($item, 201);
    }

    /**
     * The demo API validates CSRF itself so the flow from the SPA boot
     * payload (csrf.header → X-CSRF-Token) is exercised end to end.
     */
    private function assertCsrf(?ServerRequestInterface $request): void
    {
        // /api/ paths are exempt from CsrfMiddleware, so the demo checks the
        // session token itself — exactly what the SPA boot payload carries
        $session = $request?->getAttribute('session');
        $expected = $session !== null ? (string) $session->get('__csrf') : '';
        $provided = trim($request?->getHeaderLine('X-CSRF-Token') ?? '');

        if ($expected === '' || !hash_equals($expected, $provided)) {
            throw new \Oikaze\Base\HttpException(403, 'CSRF token missing or invalid (use the boot csrf header).');
        }
    }
}

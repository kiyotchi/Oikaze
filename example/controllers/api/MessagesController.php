<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\controllers\api;

use Oikaze\Base\HttpException;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;
use Example\models\Message;

/**
 * REST API for \Example\models\Message.
 * Verbs: GET/POST /api/v1/messages, GET/PUT/DELETE /api/v1/messages/{id}.
 */
final class MessagesController extends Controller implements RestController
{
    private const MODEL = '\Example\models\Message';

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    /** GET /api/v1/messages?page=1&per-page=20 */
    public function actionIndex(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $page = max(1, (int) ($request?->getQueryParams()['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($request?->getQueryParams()['per-page'] ?? 20)));

        $query = (self::MODEL)::find();
        $total = $query->count();
        $items = $query->orderBy(['id' => 'DESC'])
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->all();

        $response = $this->asJson([
            'items' => array_map([MessageResource::class, 'toArray'], $items),
            '_meta' => [
                'total' => $total,
                'page' => $page,
                'per-page' => $perPage,
                'page-count' => (int) ceil($total / $perPage),
            ],
        ]);

        return $response;
    }

    /** GET /api/v1/messages/{id} */
    public function actionView(int $id): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');

        return $this->asJson(MessageResource::toArray($item));
    }

    /** POST /api/v1/messages */
    public function actionCreate(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $item = new (self::MODEL)();
        $item->load((array) ($request?->getParsedBody() ?? []));

        if (!$item->validate()) {
            return $problem = $this->asJson([
                'title' => 'Validation failed',
                'status' => 422,
                'errors' => $item->getErrors(),
            ], 422);
        }

        $item->save();

        return $this->asJson(MessageResource::toArray($item), 201);
    }

    /** PUT/PATCH /api/v1/messages/{id} */
    public function actionUpdate(int $id, ?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');

        $item->load((array) ($request?->getParsedBody() ?? []));

        if (!$item->validate()) {
            return $this->asJson([
                'title' => 'Validation failed',
                'status' => 422,
                'errors' => $item->getErrors(),
            ], 422);
        }

        $item->save();

        return $this->asJson(MessageResource::toArray($item));
    }

    /** DELETE /api/v1/messages/{id} */
    public function actionDelete(int $id): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');
        $item->delete();

        return $this->asJson(['deleted' => true, 'id' => $id]);
    }
}
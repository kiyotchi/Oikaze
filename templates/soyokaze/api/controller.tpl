<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %API_NS%;

use Oikaze\Base\HttpException;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;

final class %CONTROLLER_CLASS%Controller extends Controller implements RestController
{
    private const MODEL = '%MODEL%';

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    /** GET %PREFIX%/%PLURAL%?page=1&per-page=20 */
    public function actionIndex(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $page = max(1, (int) ($request?->getQueryParams()['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($request?->getQueryParams()['per-page'] ?? 20)));

        $query = (self::MODEL)::find();
        $total = $query->count();
        $items = $query->orderBy(['%PK%' => 'DESC'])
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->all();

        $serializer = \Oikaze\Web\Serializer::forRequest($request ?? \Oikaze\Web\Request::current()->psr(), %RES%::class);
        $response = $this->asJson([
            'items' => $serializer->many($items),
            '_meta' => [
                'total' => $total,
                'page' => $page,
                'per-page' => $perPage,
                'page-count' => (int) ceil($total / $perPage),
            ],
        ]);
        if ($request !== null) {
            $response = $this->withPagingHeaders($response, $request, $page, $perPage, $total);
        }

        return $response;
    }

    /** GET %PREFIX%/%PLURAL%/{id} */
    public function actionView(int $id): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, '%SINGULAR% not found.');

        return $this->asJson((\Oikaze\Web\Serializer::forRequest($request ?? \Oikaze\Web\Request::current()->psr(), %RES%::class))->serialize($item));
    }

    /** POST %PREFIX%/%PLURAL% */
    public function actionCreate(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $item = new (self::MODEL)();
        $item->load((array) ($request?->getParsedBody() ?? []));

        if (!$item->validate()) {
            return $this->asJson([
                'title' => 'Validation failed',
                'status' => 422,
                'errors' => $item->getErrors(),
            ], 422);
        }

        $item->save();

        return $this->asJson((\Oikaze\Web\Serializer::forRequest($request ?? \Oikaze\Web\Request::current()->psr(), %RES%::class))->serialize($item), 201);
    }

    /** PUT/PATCH %PREFIX%/%PLURAL%/{id} */
    public function actionUpdate(int $id, ?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, '%SINGULAR% not found.');

        $item->load((array) ($request?->getParsedBody() ?? []));

        if (!$item->validate()) {
            return $this->asJson([
                'title' => 'Validation failed',
                'status' => 422,
                'errors' => $item->getErrors(),
            ], 422);
        }

        $item->save();

        return $this->asJson((\Oikaze\Web\Serializer::forRequest($request ?? \Oikaze\Web\Request::current()->psr(), %RES%::class))->serialize($item));
    }

    /** DELETE %PREFIX%/%PLURAL%/{id} */
    public function actionDelete(int $id): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, '%SINGULAR% not found.');
        $item->delete();

        return $this->asJson(['deleted' => true, 'id' => $id]);
    }
}

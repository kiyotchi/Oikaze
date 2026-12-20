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

    /**
     * 生成 REST API は既定で認証を要求する(fail-closed)。
     * 保護済みのミドルウェア構成なら `--no-auth` で生成し直すか、この定数を
     * false にすることで解除します。認証は `user` リクエスト属性
     * (SessionMiddleware / BearerTokenMiddleware が設定)を確認します。
     */
    public const AUTH_REQUIRED = %AUTH_REQUIRED%;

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
    public function actionView(int $id, ?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $this->requireApiAuth($request);
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, '%SINGULAR% not found.');

        return $this->asJson((\Oikaze\Web\Serializer::forRequest($request ?? \Oikaze\Web\Request::current()->psr(), %RES%::class))->serialize($item));
    }

    /** POST %PREFIX%/%PLURAL% */
    public function actionCreate(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $this->requireApiAuth($request);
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
        $this->requireApiAuth($request);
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
    public function actionDelete(int $id, ?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $this->requireApiAuth($request);
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, '%SINGULAR% not found.');
        $item->delete();

        return $this->asJson(['deleted' => true, 'id' => $id]);
    }

    /**
     * fail-closed 認証(生成 API 既定): `user` 属性の認証済みユーザーのみ通す。
     * SessionMiddleware / BearerTokenMiddleware が未配線なら全リクエスト 401 に
     * なります(--no-auth で生成した場合のみ解除)。
     *
     * @throws HttpException 401 未認証
     */
    private function requireApiAuth(?ServerRequestInterface $request): void
    {
        if (self::AUTH_REQUIRED !== true) {
            return;
        }
        $user = $request?->getAttribute('user');
        if (!$user instanceof \Oikaze\Auth\User || $user->isGuest()) {
            throw new HttpException(401, 'API authentication required.');
        }
    }
}

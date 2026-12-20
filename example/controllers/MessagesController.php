<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\controllers;

use Oikaze\Base\HttpException;
use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\View\GridView;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ServerRequestInterface;

final class MessagesController extends Controller
{
    private const MODEL = '\Example\models\Message';
    private const PK = 'id';
    private const ROUTE = '/messages';

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): string
    {
        $search = new \Example\models\MessageSearch;
        $params = (array) ($request?->getQueryParams() ?? []);
        $query = $search->search($params);
        $sort = Sort::fromQuery($params, array (
  0 => 'id',
  1 => 'author',
), '-id');
        $total = (clone $query)->count();
        $pagination = Pagination::fromQuery($params, $total);

        $items = (clone $query)
            ->orderBy($sort->toQueryOrders())
            ->offset($pagination->offset())
            ->limit($pagination->perPage)
            ->all();

        return $this->render('index', [
            'route' => self::ROUTE,
            'gridHtml' => GridView::widget(
                $items, $this->columns(), $sort, $pagination,
                filterModel: $search,
                baseUrl: self::ROUTE,
                options: ['csrf' => (string) ($request?->getAttribute('csrf_token') ?? '')],
            ),
        ]);
    }

    /** @generated Oikaze — 列の追加/削除・書式変更はここだけ編集する（拡張ポイント） */
    public function columns(): array
    {
        return [

        ['attribute' => 'author'],
        ['attribute' => 'body'],
        ['attribute' => 'created_at'],
        ['class' => 'actions'],

        ];
    }

    public function actionView(int $id): string
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');
        $this->layout = null;

        return $this->render('view', ['item' => $item, 'route' => self::ROUTE]);
    }

    public function actionCreate(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        $item = new (self::MODEL)();
        $posted = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        unset($posted['_csrf']);

        if ($posted !== []) {
            $item->load($posted);

            if ($item->save()) {
                return $this->redirect(self::ROUTE);
            }
        }

        return $this->render('create', [
            'item' => $item,
            'route' => self::ROUTE,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }

    public function actionEdit(int $id, ?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');
        $posted = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        unset($posted['_csrf']);

        if ($posted !== []) {
            $item->load($posted);

            if ($item->save()) {
                return $this->redirect(self::ROUTE);
            }
        }

        return $this->render('edit', [
            'item' => $item,
            'route' => self::ROUTE,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }

    public function actionDelete(int $id = 0): \Psr\Http\Message\ResponseInterface
    {
        $item = (self::MODEL)::findOne($id);
        if ($item !== null) {
            $item->delete();
        }

        return $this->redirect(self::ROUTE);
    }
}
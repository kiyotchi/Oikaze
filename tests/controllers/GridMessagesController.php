<?php

declare(strict_types=1);

namespace Oikaze\Tests\controllers;

use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\Db\Connection;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\View\GridView;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\GridEditTrait;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * M62 functional test controller mirroring the generated CRUD shape with
 * editOnGrid columns.
 */
final class GridMessagesController extends Controller
{
    use GridEditTrait;

    private const MODEL = Message::class;

    private const ROUTE = '/grid-messages';

    public function __construct(string $id, Connection $connection, Application $app)
    {
        parent::__construct($id, $app);
        Message::setDb($connection);
    }

    public function actionIndex(?ServerRequestInterface $request = null): string
    {
        $query = Message::find()->orderBy(['id' => 'ASC']);
        $total = (clone $query)->count();
        $sort = Sort::fromQuery((array) ($request?->getQueryParams() ?? []), ['author']);
        $pagination = Pagination::fromQuery((array) ($request?->getQueryParams() ?? []), $total);
        $items = (clone $query)
            ->orderBy($sort->toQueryOrders())
            ->offset($pagination->offset())
            ->limit($pagination->perPage)
            ->all();

        return $this->render('index', [
            'gridHtml' => GridView::widget(
                $items,
                $this->columns(),
                $sort,
                $pagination,
                filterModel: null,
                baseUrl: self::ROUTE,
                options: ['csrf' => (string) ($request?->getAttribute('csrf_token') ?? '')],
            ),
        ]);
    }

    /** @generated Oikaze — 列の追加/削除・書式変更はここだけ編集する(拡張ポイント) */
    public function columns(): array
    {
        return [
            ['attribute' => 'id'],
            ['attribute' => 'author', 'editOnGrid' => true],
            ['attribute' => 'body', 'editOnGrid' => true, 'editInput' => 'textarea'],
        ];
    }

    public function gridEditAttributes(): array
    {
        return $this->gridEditAttributesFromColumns($this->columns());
    }

    public function actionUpdate(?ServerRequestInterface $request = null): ResponseInterface
    {
        $response = $this->gridEditUpdate($request, self::MODEL, $this->gridEditAttributes());

        return $response ?? $this->redirect(self::ROUTE);
    }
}

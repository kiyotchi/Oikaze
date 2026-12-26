<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %CONTROLLER_NS%;

use Oikaze\Base\HttpException;
use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\Assets\GridEditAsset;
use Oikaze\View\GridView;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\GridEditTrait;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class %CONTROLLER_CLASS%Controller extends Controller
{
    /** M101: 既定は main レイアウト(コントローラー単位で差し替え可。null=レイアウト無し) */
    public ?string $layout = 'main';
    use GridEditTrait;

    private const MODEL = '%MODEL%';
    private const PK = '%PK%';
    private const ROUTE = '%ROUTE%';

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): string
    {
        $this->breadcrumbs = ['Home' => '/', %LBL_LIST% => null];
        $this->app->view->setTitle(%LBL_LIST%);

        $search = new %SEARCH_CLASS_FULL%;
        $params = (array) ($request?->getQueryParams() ?? []);
        $query = $search->search($params);
        $sort = Sort::fromQuery($params, %SORTABLE%, %DEFAULT_SORT%);
        $total = (clone $query)->count();
        $pagination = Pagination::fromQuery($params, $total);

        $items = (clone $query)%EAGER_LOAD%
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
                options: [
                    'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
                    // セル編集モーダルのランタイム(JS)。編集可能列(editOnGrid)が
                    // 無い場合は GridView 側で script が出ないため常に渡してよい
                    'editJs' => $this->app->assets->ensure([GridEditAsset::class])[1],
                ],
            ),
        ]);
    }

    /** @generated Oikaze — 列の追加/削除・書式変更はここだけ編集する（拡張ポイント） */
    public function columns(): array
    {
        return [
%COLUMNS%
        ];
    }

    public function actionView(int $id): string
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, %NOT_FOUND%);
        // M101: パンくず(layout へ自動出力)+ ページタイトル
        $this->breadcrumbs = ['Home' => '/', %LBL_LIST% => self::ROUTE, %SINGULAR% => null];
        $this->app->view->setTitle(%SINGULAR%);

        return $this->render('view', ['item' => $item, 'route' => self::ROUTE]);
    }

    public function actionCreate(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        $item = new (self::MODEL)();
        $posted = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        unset($posted['_csrf']);

        if ($request !== null) {
            $ajaxResponse = $this->validateAjax($request, $item);
            if ($ajaxResponse !== null) {
                return $ajaxResponse;
            }
        }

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
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, %NOT_FOUND%);
        $posted = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        unset($posted['_csrf']);

        if ($request !== null) {
            $ajaxResponse = $this->validateAjax($request, $item);
            if ($ajaxResponse !== null) {
                return $ajaxResponse;
            }
        }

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

    /**
     * セル編集モーダル(M62)の保存先。`columns()` の editOnGrid 属性だけが
     * 保存許可になる（利用者の拡張は columns() への 'editOnGrid' => true 追記のみ）。
     */
    public function actionUpdate(?ServerRequestInterface $request = null): ResponseInterface
    {
        $response = $this->gridEditUpdate($request, self::MODEL, $this->gridEditAttributes());

        return $response ?? $this->redirect(self::ROUTE);
    }

    /** @return list<string> 保存許可属性（columns() の editOnGrid から導出） */
    protected function gridEditAttributes(): array
    {
        return $this->gridEditAttributesFromColumns($this->columns());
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

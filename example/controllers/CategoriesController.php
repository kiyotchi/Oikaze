<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\controllers;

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

final class CategoriesController extends Controller
{
    use GridEditTrait;

    private const MODEL = '\Example\models\Category';
    private const PK = 'id';
    private const ROUTE = '/categories';

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): string
    {
        $search = new \Example\models\CategorySearch;
        $params = (array) ($request?->getQueryParams() ?? []);
        $query = $search->search($params);
        $sort = Sort::fromQuery($params, array (
  0 => 'id',
  1 => 'name',
  2 => 'created_at',
), '-id');
        $total = (clone $query)->count();
        $pagination = Pagination::fromQuery($params, $total);

        $items = (clone $query)
            // hasMany 集計カラム表示用の eager load（N+1 回避）
            ->with(['messages'])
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

        ['attribute' => 'name'],
        // hasMany リレーションの表示例(M10): 関連メッセージ数のバッジをリンクで表示。
        // eager load 済みなので count() は追加クエリを発行しない。
        // クリックで MessageSearch の category_id 絞り込みへ飛ばす
        // (Html::a は text を encode するため、badge のクラスは <a> 側に付ける)
        ['label' => 'メッセージ数', 'content' => function (\Example\models\Category $item): string {
            $n = \count($item->messages);
            $class = $n > 0
                ? 'inline-block rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-700'
                : 'inline-block rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500';

            return \Oikaze\Helpers\Html::a($n . ' 件', \Oikaze\Helpers\Url::to('/messages', ['MessageSearch' => ['category_id' => (int) $item->id]]), ['class' => $class]);
        }],
        ['attribute' => 'created_at', 'filter' => 'date-range', 'format' => 'datetime'],
        ['class' => 'actions'],

        ];
    }

    public function actionView(int $id): string
    {
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Category not found.');
        $this->layout = null;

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
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Category not found.');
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

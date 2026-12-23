<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\controllers;

use Oikaze\Base\HttpException;
use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Example\models\Message;
use Oikaze\Assets\GridEditAsset;
use Oikaze\View\GridView;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\GridEditTrait;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class MessagesController extends Controller
{
    use GridEditTrait;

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
  2 => 'status',
  3 => 'is_public',
  4 => 'category_id',
  5 => 'created_at',
), '-id');
        $total = (clone $query)->count();
        $pagination = Pagination::fromQuery($params, $total);

        $items = (clone $query)
            // relation カラム表示用の eager load（N+1 回避）
            ->with(['category'])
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

        // セル編集モーダル(M62): 'editOnGrid' => true の列はクリックで編集できる。
        // 入力部品は editInput で上書可、選択肢は editItems(または filterItems)を流用する
        ['attribute' => 'author', 'editOnGrid' => true],
        ['attribute' => 'body', 'editOnGrid' => true, 'editInput' => 'textarea'],
        ['attribute' => 'status', 'editOnGrid' => true, 'filter' => 'select',
            'editItems' => ['draft' => '下書き', 'published' => '公開'],
            // 'content' (YII2 相当): セル HTML 全体を callable で raw 上書き
            // (editOnGrid と併用すると、表示はバッジ・クリックで編集モーダル)
            'content' => function (Message $item): string {
                return (string) $item->getAttributeValue('status') === 'published'
                    ? '<span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">公開</span>'
                    : '<span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">下書き</span>';
            },
        ],        ['attribute' => 'is_public', 'editOnGrid' => true, 'format' => 'boolean',
            'filter' => 'select', 'filterItems' => ['1' => 'はい', '0' => 'いいえ']],
        //リレーション列(M71): Yii2 流のドットパス 'category.name' で表示。
        //値は $item->getAttributeValue('category.name')(eager load は actionIndex の with())。
        //filter は FK 列(attribute)側に付く。旧構文 'relation'/'relationLabel' も引き続き利用可
        ['attribute' => 'category_id', 'value' => 'category.name', 'filter' => 'select',
            'filterItems' => \Example\models\Category::dropdown()],
        ['attribute' => 'created_at'],
        ['label' => 'test', 'content' => function( Message $model ): string{ return 'test'; }],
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
        $item = (self::MODEL)::findOne($id) ?? throw new HttpException(404, 'Message not found.');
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

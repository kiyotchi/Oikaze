<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Assets\AssetManager;
use Oikaze\Assets\GridEditAsset;
use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\View\GridView;
use Oikaze\Web\Html;
use PHPUnit\Framework\TestCase;

/**
 * M62: GridView editOnGrid columns — cell markup, input-kind resolution,
 * CSRF/editJs gating and the asset bundle.
 */
final class GridViewEditTest extends TestCase
{
    /** @var list<ActiveRecord> */
    private array $items;

    private Sort $sort;

    private Pagination $pagination;

    private ?Connection $connection = null;

    protected function setUp(): void
    {
        $this->connection = new Connection(['dsn' => 'sqlite::memory:']);
        ActiveRecord::setDb($this->connection);
        (new Migrator($this->connection, __DIR__ . '/../migrations/'))->up();

        $item = new Message();
        $item->load(['author' => 'Taro', 'body' => 'Hello', 'created_at' => '2026-12-23 10:00:00']);
        $this->items = [$item];

        $this->sort = new Sort(['author']);
        $this->pagination = new Pagination(1, 20, 1);
    }

    protected function tearDown(): void
    {
        // unhook the shared default connection (other suites must register their own)
        ActiveRecord::setDb(new Connection(['dsn' => 'sqlite::memory:']));
        $this->connection = null;
    }

    /** @var array<string, string> widget option defaults for editing */
    private const CSRF = ['csrf' => 'tok-1', 'editJs' => ['/assets/grid/grid-edit-x.js']];

    /** @param list<array<string, mixed>> $columns @param array<string, mixed> $options */
    private function widget(array $columns, array $options, string $baseUrl = '/messages', ?ActiveRecord $filterModel = null): string
    {
        return GridView::widget(
            $this->items,
            $columns,
            $this->sort,
            $this->pagination,
            filterModel: $filterModel,
            baseUrl: $baseUrl,
            options: $options,
        );
    }

    // ---- not editable ---------------------------------------------------------

    public function testNoEditOnGridKeepsPlainCells(): void
    {
        $html = $this->widget(
            [['attribute' => 'id'], ['attribute' => 'author']],
            self::CSRF,
        );

        self::assertStringNotContainsString('oikaze-grid-edit', $html);
        self::assertStringNotContainsString('data-edit-', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testWithoutCsrfEditingIsDisabled(): void
    {
        $html = $this->widget([['attribute' => 'author', 'editOnGrid' => true]], ['editJs' => ['/js/x.js']]);

        self::assertStringNotContainsString('oikaze-grid-edit', $html);
        self::assertStringNotContainsString('data-edit-', $html);
    }

    public function testWithoutEditJsCellsActiveButNoScript(): void
    {
        $html = $this->widget([['attribute' => 'author', 'editOnGrid' => true]], ['csrf' => 'tok-1']);

        self::assertStringContainsString('oikaze-grid-edit', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    // ---- cell / wrapper markup --------------------------------------------------

    public function testEditableCellCarriesDataAttributes(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true], ['attribute' => 'body']],
            self::CSRF,
        );

        self::assertStringContainsString(
            'class="gridview" data-grid="/messages" data-edit-action="/messages/update" data-edit-csrf="tok-1"',
            $html,
        );
        self::assertStringContainsString(
            '<td class="px-3 py-2 text-slate-700 cursor-pointer hover:bg-sky-50 oikaze-grid-edit" tabindex="0" role="button"'
            . ' title="クリックして編集" data-edit-attribute="author" data-edit-pk="0"'
            . ' data-edit-value="Taro" data-edit-label="投稿者" data-edit-input="text">',
            $html,
        );
        // 見出しもモデルの attributeLabels を使う(YII2 getAttributeLabel 相当)
        self::assertStringContainsString('data-edit-label="投稿者"', $html);
        self::assertStringContainsString('<script type="module" src="/assets/grid/grid-edit-x.js"></script>', $html);
        // editable and plain cells live in different columns
        self::assertSame(1, substr_count($html, 'oikaze-grid-edit'));
    }

    public function testRadioCellEmbedsItemsAsEscapedJson(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true, 'editInput' => 'radio', 'editItems' => ['draft' => '下書き', 'a<b' => '危<険']]],
            self::CSRF,
        );

        self::assertStringContainsString('data-edit-input="radio"', $html);
        // JSON_HEX_* keeps tag characters out before the generic HTML escaping
        self::assertStringContainsString(
            '{&quot;draft&quot;:&quot;下書き&quot;,&quot;a\u003Cb&quot;:&quot;危\u003C険&quot;}',
            $html,
        );
    }

    public function testEditItemsWinOverFilterItems(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true, 'filter' => 'select', 'filterItems' => ['x' => 'X'], 'editItems' => ['y' => 'Y']]],
            self::CSRF,
        );

        self::assertStringContainsString('data-edit-items="{&quot;y&quot;:&quot;Y&quot;}"', $html);
    }

    // ---- input-kind resolution ---------------------------------------------------

    public function testInputKindResolutionMatrix(): void
    {
        foreach (self::kindCases() as $label => [$column, $expectedKind]) {
            $html = $this->widget([$column + ['editOnGrid' => true]], self::CSRF);
            $expected = $expectedKind === ''
                ? 0
                : 1;
            self::assertSame($expected, substr_count($html, 'oikaze-grid-edit'), $label);
            if ($expectedKind !== '') {
                self::assertStringContainsString('data-edit-input="' . $expectedKind . '"', $html, $label);
            }
        }
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function kindCases(): array
    {
        return [
            'boolean format → checkbox' => [['attribute' => 'author', 'format' => 'boolean'], 'checkbox'],
            'datetime format → datetime' => [['attribute' => 'created_at', 'format' => 'datetime'], 'datetime'],
            'date format → date' => [['attribute' => 'created_at', 'format' => 'date'], 'date'],
            'select filter → radio' => [['attribute' => 'author', 'filter' => 'select', 'filterItems' => ['a' => 'A']], 'radio'],
            'number filter → number' => [['attribute' => 'author', 'filter' => 'number'], 'number'],
            'default → text' => [['attribute' => 'author'], 'text'],
            'explicit textarea overrides filter' => [['attribute' => 'author', 'filter' => 'number', 'editInput' => 'textarea'], 'textarea'],
            'explicit date' => [['attribute' => 'author', 'editInput' => 'date'], 'date'],
            'grouped checkbox with items' => [['attribute' => 'author', 'editInput' => 'checkbox', 'editItems' => ['a' => 'A']], 'checkbox'],
            'bool editOnGrid=false is ignored' => [['attribute' => 'author', 'editOnGrid' => false], ''],
        ];
    }

    // ---- ignored / invalid configurations ----------------------------------------

    public function testRadioWithoutItemsRendersPlainCell(): void
    {
        $html = $this->widget([['attribute' => 'author', 'editOnGrid' => true, 'filter' => 'select']], self::CSRF);

        self::assertStringNotContainsString('oikaze-grid-edit', $html);
    }

    public function testExplicitCheckboxWithoutItemsOrBooleanFormatIsIgnored(): void
    {
        $plain = $this->widget([['attribute' => 'author', 'editOnGrid' => true, 'editInput' => 'checkbox']], self::CSRF);
        self::assertStringNotContainsString('oikaze-grid-edit', $plain);
    }

    public function testUnknownEditInputFallsBackToAutoResolution(): void
    {
        $html = $this->widget([['attribute' => 'author', 'editOnGrid' => true, 'editInput' => 'colorize']], self::CSRF);

        // unknown kind falls back to the automatic mapping (text here)
        self::assertStringContainsString('data-edit-input="text"', $html);
    }

    public function testEditOnGridOnValueCallableColumnIsIgnored(): void
    {
        $html = $this->widget(
            [['label' => '抜粋', 'value' => static fn (): string => 'x', 'editOnGrid' => true]],
            self::CSRF,
        );

        self::assertStringNotContainsString('oikaze-grid-edit', $html);
    }

    public function testEmptyItemsArrayWithChoiceKindRendersPlainCell(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true, 'filter' => 'select', 'editItems' => []]],
            self::CSRF,
        );

        // empty choices → no usable modal → the column renders as a plain cell
        self::assertStringNotContainsString('oikaze-grid-edit', $html);
    }

    public function testMultipleEditableColumnsAndMultipleScripts(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true], ['attribute' => 'body', 'editOnGrid' => true]],
            ['csrf' => 'tok-1', 'editJs' => ['/a.js', '', '/b.js']],
        );

        self::assertSame(2, substr_count($html, 'oikaze-grid-edit'));
        self::assertStringContainsString('<script type="module" src="/a.js"></script>', $html);
        self::assertStringContainsString('<script type="module" src="/b.js"></script>', $html);
        self::assertStringNotContainsString('src=""', $html);
    }

    // ---- 検索 select の選択肢(key 保持)・空文字 = 条件なし ---------------------

    public function testSelectFilterKeepsNumericItemKeysInOrder(): void
    {
        $filterModel = new Message();
        $filterModel->load(['author' => 'x']); // is_public は未送信(null)
        $html = $this->widget(
            [['attribute' => 'is_public', 'filter' => 'select', 'filterItems' => ['1' => 'はい', '0' => 'いいえ']]],
            [],
            '/messages',
            $filterModel,
        );

        // array_merge は数値キーを切り直して 0=はい/1=いいえ と入れ替えるため
        // 配列和(`+`)で空選択肢を足す
        self::assertStringContainsString(
            '<option value="" selected>--</option><option value="1">はい</option><option value="0">いいえ</option>',
            $html,
        );
    }

    public function testSelectFilterDoesNotSelectZeroForEmptySearchValue(): void
    {
        $filterModel = new Message();
        $filterModel->load(['is_public' => '']); // 数値列に '' は 0 にキャストされない
        $html = $this->widget(
            [['attribute' => 'is_public', 'filter' => 'select', 'filterItems' => ['1' => 'はい', '0' => 'いいえ']]],
            [],
            '/messages',
            $filterModel,
        );

        self::assertStringContainsString('<option value="" selected>--</option>', $html);
        self::assertStringNotContainsString('value="0" selected', $html);
        self::assertStringNotContainsString('value="1" selected', $html);
    }

    // ---- header labels (attributeLabels 解決) -------------------------------------

    public function testHeaderLabelComesFromAttributeLabels(): void
    {
        $html = $this->widget([['attribute' => 'author']], self::CSRF);

        // Message::attributeLabels: author => 投稿者
        self::assertStringContainsString('<span>投稿者</span>', $html);
        self::assertStringNotContainsString('<span>author</span>', $html);
    }

    public function testHeaderLabelPrefersColumnLabelAndFallsBackToAttribute(): void
    {
        $explicit = $this->widget([['attribute' => 'author', 'label' => '執筆者']], self::CSRF);
        self::assertStringContainsString('<span>執筆者</span>', $explicit);

        // attributeLabels に無い属性は従来どおり属性名
        $unknown = $this->widget([['attribute' => 'no_label_attr']], self::CSRF);
        self::assertStringContainsString('>no_label_attr</th>', $unknown);
    }

    public function testHeaderLabelFallsBackToAttributeWithoutModel(): void
    {
        $html = GridView::widget(
            [],
            [['attribute' => 'author']],
            $this->sort,
            $this->pagination,
            filterModel: null,
            baseUrl: '',
        );

        // items 無しでも見出しは描画される(ラベル源が無ければ属性名)
        self::assertStringContainsString('<span>author</span>', $html);
    }

    // ---- asset bundle -------------------------------------------------------------

    // ---- content callable (YII2 DataColumn 'content' 相当) ------------------------

    public function testContentCallableRendersRawHtml(): void
    {
        $html = $this->widget(
            [['label' => '中身', 'content' => static fn (Message $m): string => '<b>' . Html::encode((string) $m->getAttributeValue('body')) . '</b>']],
            self::CSRF,
        );

        // raw output: developer escapes explicitly (Html::encode)
        self::assertStringContainsString('<b>Hello</b>', $html);
    }

    public function testContentCallableReceivesTheModel(): void
    {
        $html = $this->widget([['content' => static fn (Message $m): string => strtoupper((string) $m->getAttributeValue('author'))]], self::CSRF);

        self::assertStringContainsString('TARO', $html);
    }

    public function testContentCallableTakesPrecedenceOverValueAttributeAndFormat(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'value' => static fn (): string => 'VALUE', 'format' => 'boolean', 'content' => static fn (): string => '<i>CONTENT</i>']],
            self::CSRF,
        );

        self::assertStringContainsString('<i>CONTENT</i>', $html);
        self::assertStringNotContainsString('Taro', $html);
        self::assertStringNotContainsString('VALUE', $html);
        self::assertStringNotContainsString('はい', $html); // format not applied
    }

    public function testContentCallableKeepsEditOnGridCell(): void
    {
        $html = $this->widget(
            [['attribute' => 'author', 'editOnGrid' => true, 'content' => static fn (): string => '<mark>M</mark>']],
            self::CSRF,
        );

        self::assertStringContainsString('oikaze-grid-edit', $html);
        self::assertStringContainsString('data-edit-attribute="author"', $html);
        self::assertStringContainsString('<mark>M</mark>', $html);
    }

    // ---- 検索/クリア・削除 form 参照(nested form 修正) ------------------------------

    public function testSearchButtonReferencesSearchFormWithoutNesting(): void
    {
        // filterModel 付きの widget で検索 form と操作行を検証
        $html = $this->widget([['attribute' => 'author', 'filter' => 'text']], ['csrf' => 'tok-1'], '/messages', $this->items[0]);

        self::assertStringContainsString('<form id="grid-search" method="get" action="/messages">', $html);
        self::assertStringContainsString('class="rounded-lg bg-slate-800 px-4 py-1.5 text-xs text-white hover:bg-slate-700" form="grid-search"', $html);
        // form はテーブルを囲み、操作行は form 外(直後)
        $formPos = (int) strpos($html, '<form id="grid-search"');
        $tablePos = (int) strpos($html, '<table');
        $buttonPos = (int) strpos($html, 'form="grid-search"');
        self::assertGreaterThan($formPos, $tablePos);
        self::assertGreaterThan($tablePos, $buttonPos);
        self::assertStringContainsString('>クリア</a>', $html);
    }

    public function testDeleteButtonsReferenceHiddenFormsOutsideTheTable(): void
    {
        $html = $this->widget([['class' => 'actions']], self::CSRF);

        self::assertStringContainsString('<button type="submit" form="grid-delete-0"', $html);
        self::assertStringContainsString('<form id="grid-delete-0" method="post" action="/messages/delete">', $html);
        // テーブル内に POST form をネストさせない
        $tableEnd = (int) strpos($html, '</table>');
        $deletePos = (int) strpos($html, '<form id="grid-delete-0"');
        self::assertGreaterThan($tableEnd, $deletePos);
        self::assertStringContainsString(Html::csrfField('tok-1'), $html);
    }

    public function testDeleteControlsSuppressedWithoutCsrf(): void
    {
        $html = $this->widget([['class' => 'actions']], []);

        self::assertStringNotContainsString('grid-delete-', $html);
        self::assertStringNotContainsString('削除', $html);
    }

    // ---- asset bundle -------------------------------------------------------------

    public function testGridEditAssetPublishesHashedJs(): void
    {
        $base = sys_get_temp_dir() . '/oikaze-m62-' . bin2hex(random_bytes(4));
        $manager = new AssetManager($base, '/m62/');
        [$css, $js] = $manager->ensure([GridEditAsset::class]);

        self::assertSame([], $css);
        self::assertCount(1, $js);
        self::assertMatchesRegularExpression('#^/m62/grid_edit-[a-f0-9]+\.js$#', $js[0]);
        self::assertFileExists($base . '/' . basename($js[0]));

        // repeated ensure() is idempotent
        [, $js2] = $manager->ensure([GridEditAsset::class]);
        self::assertSame($js[0], $js2[0]);
    }

    public function testGridEditRuntimeIsCspSafe(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../assets/grid/grid-edit.js');
        self::assertDoesNotMatchRegularExpression('/\beval\s*\(/', $source);
        self::assertDoesNotMatchRegularExpression('/new\s+Function/', $source);
        self::assertDoesNotMatchRegularExpression('/document\.write/', $source);
        self::assertDoesNotMatchRegularExpression('/\.innerHTML/', $source);

        // ESM + global surface for browser and node --test
        self::assertStringContainsString('export ', $source);
        self::assertStringContainsString('window.OikazeGridEdit', $source);
    }
}

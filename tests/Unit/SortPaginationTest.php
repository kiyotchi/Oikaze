<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use PHPUnit\Framework\TestCase;

final class SortPaginationTest extends TestCase
{
    // ---- Sort ---------------------------------------------------------------

    public function testParseQueryOrders(): void
    {
        $sort = Sort::fromQuery(['sort' => '-created_at,id'], ['id', 'name', 'created_at']);

        self::assertSame([['created_at', 'DESC'], ['id', 'ASC']], $sort->orders());
        self::assertSame(['created_at' => 'DESC', 'id' => 'ASC'], $sort->toQueryOrders());
        self::assertSame('desc', $sort->directionOf('created_at'));
        self::assertSame('asc', $sort->directionOf('id'));
        self::assertNull($sort->directionOf('name'));
        self::assertSame(' ▼', $sort->indicator('created_at'));
    }

    public function testDefaultSortAppliesWhenMissing(): void
    {
        $sort = Sort::fromQuery([], ['id', 'name'], defaultSort: '-id');

        self::assertSame([['id', 'DESC']], $sort->orders());
    }

    public function testUnlistedAttributesIgnored(): void
    {
        $sort = Sort::fromQuery(['sort' => 'id,-secret,column'], ['id']);

        self::assertSame([['id', 'ASC']], $sort->orders());
    }

    public function testLinkTogglesDirection(): void
    {
        $sort = Sort::fromQuery(['sort' => 'author'], ['id', 'author'], baseParams: ['MessageSearch[body]' => 'x']);

        // 既定ソート author を保持しつつ、unsorted attr を追記（multi-sort・Yii 相当）
        $asc = $sort->link('id', '/messages');
        self::assertSame('/messages?MessageSearch%5Bbody%5D=x&sort=author%2Cid', $asc);

        // the same instance after link? (link is read-only) — ascending author → desc
        $sort2 = Sort::fromQuery(['sort' => 'author'], ['id', 'author']);
        $desc = $sort2->link('author', '/messages');
        self::assertSame('/messages?sort=-author', $desc);

        // desc author → removed
        $sort3 = Sort::fromQuery(['sort' => '-author'], ['id', 'author']);
        self::assertSame('/messages', $sort3->link('author', '/messages'));
    }

    public function testLinkSkipsUnlistedAttribute(): void
    {
        $sort = Sort::fromQuery(['sort' => 'id'], ['id']);

        // 未許可属性の link() は現在のソートを壊さない
        self::assertSame('/messages?sort=id', $sort->link('password_hash', '/messages'));
    }

    // ---- Pagination ---------------------------------------------------------

    public function testFromQueryClamps(): void
    {
        $pagination = Pagination::fromQuery(['page' => '9', 'per-page' => '500'], 250);

        self::assertSame(3, $pagination->page); // clamped to the last page
        self::assertSame(100, $pagination->perPage); // clamped to the max
        self::assertSame(3, $pagination->pageCount());
        self::assertSame(200, $pagination->offset());
    }

    public function testZeroTotalYieldsSinglePage(): void
    {
        $pagination = Pagination::fromQuery([], 0);

        self::assertSame(1, $pagination->page);
        self::assertSame(0, $pagination->total);
        self::assertSame(0, $pagination->offset());
    }

    public function testLinksPreserveOtherParams(): void
    {
        $pagination = Pagination::fromQuery(
            ['page' => '1', 'per-page' => '10'],
            25,
            baseParams: ['MessageSearch[author]' => 'ai', 'sort' => 'id'],
        );

        $links = $pagination->links('/messages');
        self::assertCount(3, $links);
        self::assertSame(2, $links[1][0]);
        self::assertSame('/messages?MessageSearch%5Bauthor%5D=ai&sort=id&page=2&per-page=10', $links[1][1]);
    }
}

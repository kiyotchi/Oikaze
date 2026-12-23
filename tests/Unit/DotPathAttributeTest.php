<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Data\Pagination;
use Oikaze\Data\Sort;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Tests\Support\Models\Author;
use Oikaze\Tests\Support\Models\Book;
use Oikaze\Tests\Support\Models\Profile;
use Oikaze\View\GridView;
use PHPUnit\Framework\TestCase;

/**
 * M71: ドットパス属性 — 'author.name' / 'author.profile.bio' のような
 * リレーション連鎖経由の値取得(Yii2 相当)と GridView での表示。
 */
final class DotPathAttributeTest extends TestCase
{
    private Connection $db;

    private \PDO $pdo;

    protected function setUp(): void
    {
        $this->db = new Connection(['dsn' => 'sqlite::memory:']);
        $this->pdo = $this->db->getPdo();
        $this->pdo->exec('CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $this->pdo->exec('CREATE TABLE profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, bio TEXT)');
        $this->pdo->exec('CREATE TABLE books (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, title TEXT)');

        $this->pdo->exec("INSERT INTO authors (id, name) VALUES (1, 'Alice'), (2, 'Bob')");
        $this->pdo->exec("INSERT INTO profiles (id, author_id, bio) VALUES (1, 1, 'Alice bio')");
        $this->pdo->exec("INSERT INTO books (id, author_id, title) VALUES (1, 1, 'Alpha'), (2, NULL, 'Orphan')");

        ActiveRecord::setDb($this->db);
    }

    public function testDotPathResolvesLazyRelation(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);
        self::assertSame('Alice', $book->getAttributeValue('author.name'));
    }

    public function testDotPathNestedRelation(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);
        self::assertSame('Alice bio', $book->getAttributeValue('author.profile.bio'));
    }

    public function testDotPathEagerLoadedAddsNoQuery(): void
    {
        $book = Book::find()->with(['author.profile'])->where(['id' => 1])->one();
        self::assertNotNull($book);
        self::assertTrue($book->isRelationPopulated('author'));
        self::assertTrue($book->author instanceof Author && $book->author->isRelationPopulated('profile'));
        self::assertSame('Alice bio', $book->getAttributeValue('author.profile.bio'));
    }

    public function testDotPathMissingRelationReturnsNull(): void
    {
        $book = Book::findOne(2); // author_id NULL
        self::assertNotNull($book);
        self::assertNull($book->getAttributeValue('author.name'));
        self::assertNull($book->getAttributeValue('author.profile.bio'));
    }

    public function testDotPathUnknownSegmentReturnsNull(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);
        self::assertNull($book->getAttributeValue('unknown.name'));
        self::assertNull($book->getAttributeValue('author.unknown'));
        self::assertNull($book->getAttributeValue('author.name.sub'));
    }

    public function testDotPathToManyIntermediateTakesFirstRow(): void
    {
        $author = Author::findOne(1);
        self::assertNotNull($author);
        self::assertSame(1, (int) $author->id);
        // books は hasMany: 中間の最初の 1 件を経由して末端の列を取る
        self::assertSame('Alpha', $author->getAttributeValue('books.title'));
    }

    public function testDotPathTerminalRelationReturnsRecord(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);
        // パス末端がリレーション名の場合はその値(hasOne → レコード)
        self::assertInstanceOf(Profile::class, $book->getAttributeValue('author.profile'));

        $orphan = Book::findOne(2);
        self::assertNotNull($orphan);
        self::assertNull($orphan->getAttributeValue('author.name'));
    }

    public function testPlainAttributesUnchanged(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);
        self::assertSame('Alpha', $book->getAttributeValue('title'));
        self::assertSame('1', (string) $book->getAttributeValue('id'));
    }

    public function testAttributePathLabel(): void
    {
        $book = new Book();
        self::assertSame('', $book->getAttributePathLabel('unknown.name'));
        self::assertSame('', $book->getAttributePathLabel('unknownColumn.name'));
        self::assertSame('著者名', $book->getAttributePathLabel('author.name'));
        self::assertSame('bio', $book->getAttributePathLabel('author.profile.bio'));
        self::assertSame('title', $book->getAttributePathLabel('title'));
    }

    public function testGridViewRendersDotPathColumn(): void
    {
        $items = Book::find()->with(['author', 'author.profile'])->orderBy(['id' => 'ASC'])->all();
        $html = GridView::widget(
            $items,
            [
                ['attribute' => 'title'],
                ['attribute' => 'author.name'],
                ['attribute' => 'author.profile.bio'],
                ['attribute' => 'author_id', 'value' => 'author.name'],
            ],
            Sort::fromQuery([], ['title'], '-id'),
            Pagination::fromQuery([], \count($items)),
        );

        self::assertStringContainsString('>Alpha</td>', $html);
        self::assertStringContainsString('>Alice</td>', $html);
        self::assertStringContainsString('>Alice bio</td>', $html);
        // author NULL 行は空セル(FK id すら出さない)
        self::assertStringContainsString('<td class="px-3 py-2 text-slate-700"></td>', $html);
        // value 文字列パス: FK 列(author_id)でもリレーション先のラベルを表示
        self::assertSame(2, substr_count($html, '>Alice</td>'));
    }

    public function testGridViewDotPathHeaderUsesRelatedModelLabel(): void
    {
        $items = Book::find()->with(['author'])->all();
        $html = GridView::widget(
            $items,
            [['attribute' => 'author.name']],
            Sort::fromQuery([], [], '-id'),
            Pagination::fromQuery([], \count($items)),
        );

        self::assertStringContainsString('>著者名</th>', $html);
    }

    public function testDotPathColumnHasNoFilterAndNotEditable(): void
    {
        $items = Book::find()->with(['author'])->all();
        $html = GridView::widget(
            $items,
            [
                ['attribute' => 'author.name'],
                ['attribute' => 'author_id', 'value' => 'author.name', 'filter' => 'select', 'filterItems' => ['1' => 'Alice']],
            ],
            Sort::fromQuery([], [], '-id'),
            Pagination::fromQuery([], \count($items)),
            filterModel: new Book(),
            baseUrl: '/books',
            options: ['csrf' => 'tok'],
        );

        // ドットパス列は検索モデル属性でないのでフィルタ無し。FK 列(author_id)は通常どおり
        self::assertStringNotContainsString('Book[author.name]', $html);
        self::assertStringContainsString('Book[author_id]', $html);
        // 編集モーダルは動かない(遅延ロード列は保存不可)
        self::assertStringNotContainsString('oikaze-grid-edit', $html);
    }
}

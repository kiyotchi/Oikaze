<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\ActiveQuery;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Tests\Support\Models\Author;
use Oikaze\Tests\Support\Models\Book;
use Oikaze\Tests\Support\Models\LegacyBook;
use Oikaze\Tests\Support\Models\Profile;
use Oikaze\Tests\Support\Models\Tag;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M18: Eager Loading (with / joinWith / viaTable / asArray / indexBy / batch / each)
 * and CRUD N+1 elimination.
 */
final class EagerLoadingTest extends TestCase
{
    private Connection $db;

    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m18-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);

        $this->db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/eager.sqlite']);
        $pdo = $this->db->getPdo();
        $pdo->exec('CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER NOT NULL, bio TEXT)');
        $pdo->exec('CREATE TABLE books (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER REFERENCES authors(id), title TEXT NOT NULL, status INTEGER NOT NULL DEFAULT 1)');
        $pdo->exec('CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE book_tag (book_id INTEGER NOT NULL, tag_id INTEGER NOT NULL, active INTEGER NOT NULL DEFAULT 1, PRIMARY KEY (book_id, tag_id))');

        $pdo->exec("INSERT INTO authors (id, name) VALUES (1, 'Alice'), (2, 'Bob'), (3, 'Carol')");
        $pdo->exec("INSERT INTO profiles (author_id, bio) VALUES (1, 'Alice bio'), (2, 'Bob bio')");
        $pdo->exec("INSERT INTO books (id, author_id, title, status) VALUES
            (1, 1, 'Alpha', 1),
            (2, 1, 'Beta', 0),
            (3, 2, 'Gamma', 1),
            (4, 3, 'Delta', 1),
            (5, NULL, 'Orphan', 1)");
        $pdo->exec("INSERT INTO tags (id, name) VALUES (1, 'php'), (2, 'db'), (3, 'testing')");
        $pdo->exec("INSERT INTO book_tag (book_id, tag_id, active) VALUES
            (1, 1, 1), (1, 2, 0), (1, 3, 1),
            (2, 2, 1),
            (3, 1, 1),
            (4, 3, 1)");

        ActiveRecord::setDb($this->db);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
            }
            @rmdir($this->tmpDir);
        }
    }

    private function warmSchemas(): void
    {
        foreach ([Author::class, Profile::class, Book::class, Tag::class, LegacyBook::class] as $class) {
            $class::find()->limit(1)->all();
        }
        $this->db->resetQueryCount();
    }

    public function testWithBelongsToExecutesTwoQueriesAndPopulatesRelation(): void
    {
        $this->warmSchemas();

        $books = Book::find()->with('author')->orderBy(['id' => 'ASC'])->all();

        self::assertSame(2, $this->db->getQueryCount());
        self::assertCount(5, $books);
        self::assertInstanceOf(Book::class, $books[0]);
        self::assertTrue($books[0]->isRelationPopulated('author'));
        self::assertInstanceOf(Author::class, $books[0]->author);
        self::assertSame('Alice', $books[0]->author->name);
        self::assertSame('Bob', $books[2]->author->name);
        self::assertTrue($books[4]->isRelationPopulated('author'));
        self::assertNull($books[4]->author);

        // accessing the eager-loaded relation adds no query
        self::assertSame(2, $this->db->getQueryCount());
    }

    public function testWithHasManyNestedAndClosureConstrainedRelations(): void
    {
        $this->warmSchemas();

        // nested: books -> author -> profile (3 queries)
        $books = Book::find()->with('author.profile')->orderBy(['id' => 'ASC'])->all();
        self::assertSame(3, $this->db->getQueryCount());
        self::assertSame('Alice bio', $books[0]->author->profile->bio);
        self::assertTrue($books[0]->author->isRelationPopulated('profile'));
        self::assertNull($books[3]->author->profile); // Carol has no profile
        self::assertTrue($books[3]->author->isRelationPopulated('profile'));

        // hasMany eager loading: authors -> books (2 queries)
        $this->db->resetQueryCount();
        $authors = Author::find()->with('books')->orderBy(['id' => 'ASC'])->all();
        self::assertSame(2, $this->db->getQueryCount());
        self::assertCount(2, $authors[0]->books);
        self::assertSame(['Alpha', 'Beta'], array_map(static fn (Book $b): string => $b->title, $authors[0]->books));
        self::assertCount(1, $authors[2]->books);

        // closure constrains the related query
        $this->db->resetQueryCount();
        $filtered = Book::find()->with([
            'author' => static fn (ActiveQuery $q): ActiveQuery => $q->where(['name' => 'Bob']),
        ])->orderBy(['id' => 'ASC'])->all();
        self::assertSame(2, $this->db->getQueryCount());
        self::assertNull($filtered[0]->author);
        self::assertSame('Bob', $filtered[2]->author->name);
        self::assertNull($filtered[3]->author);

        // closure on hasMany (where + order)
        $onlyActive = Author::find()->with([
            'books' => static fn (ActiveQuery $q): ActiveQuery => $q->where(['status' => 1])->orderBy(['id' => 'ASC']),
        ])->where(['id' => 1])->all();
        self::assertCount(1, $onlyActive[0]->books);
        self::assertSame('Alpha', $onlyActive[0]->books[0]->title);
    }

    public function testViaTableLazyWithViaOnAndEager(): void
    {
        $this->warmSchemas();

        $book1 = Book::findOne(1);
        self::assertNotNull($book1);

        $this->db->resetQueryCount();
        $tags = $book1->tags;
        self::assertSame(2, $this->db->getQueryCount()); // junction + tags
        self::assertSame(['php', 'db', 'testing'], array_map(static fn (Tag $t): string => $t->name, $tags));

        $book1->unsetRelation('tags');
        $this->db->resetQueryCount();
        $active = $book1->activeTags;
        self::assertSame(2, $this->db->getQueryCount());
        self::assertSame(['php', 'testing'], array_map(static fn (Tag $t): string => $t->name, $active));

        // eager via (books + junction + tags = 3 queries)
        $this->db->resetQueryCount();
        $books = Book::find()->with('tags')->orderBy(['id' => 'ASC'])->all();
        self::assertSame(3, $this->db->getQueryCount());
        self::assertTrue($books[0]->isRelationPopulated('tags'));
        self::assertSame(['php', 'db', 'testing'], array_map(static fn (Tag $t): string => $t->name, $books[0]->tags));
        self::assertSame(['db'], array_map(static fn (Tag $t): string => $t->name, $books[1]->tags));
        self::assertSame([], $books[4]->tags);
        self::assertSame(3, $this->db->getQueryCount()); // no lazy queries on access

        // eager via with viaOn filter
        $this->db->resetQueryCount();
        $books2 = Book::find()->with('activeTags')->orderBy(['id' => 'ASC'])->all();
        self::assertSame(3, $this->db->getQueryCount());
        self::assertSame(['php', 'testing'], array_map(static fn (Tag $t): string => $t->name, $books2[0]->activeTags));
        self::assertSame(['db'], array_map(static fn (Tag $t): string => $t->name, $books2[1]->activeTags));
        self::assertSame([], $books2[4]->activeTags);
    }

    public function testJoinWithFiltersAndEagerLoads(): void
    {
        $this->warmSchemas();

        $aliceBooks = Book::find()
            ->joinWith('author')
            ->where(['authors.name' => 'Alice'])
            ->orderBy(['books.id' => 'ASC'])
            ->all();
        self::assertSame(2, $this->db->getQueryCount()); // joined main query + authors IN
        self::assertSame(['Alpha', 'Beta'], array_map(static fn (Book $b): string => $b->title, $aliceBooks));
        self::assertTrue($aliceBooks[0]->isRelationPopulated('author'));
        self::assertSame('Alice', $aliceBooks[0]->author->name);

        // LEFT JOIN includes the orphan book
        $this->db->resetQueryCount();
        $all = Book::find()->joinWith('author', 'LEFT')->orderBy(['books.id' => 'ASC'])->all();
        self::assertSame(2, $this->db->getQueryCount());
        self::assertCount(5, $all);
        self::assertSame('Alice', $all[0]->author->name);
        self::assertNull($all[4]->author);

        // viaTable relation falls back to eager loading (no SQL join)
        $this->db->resetQueryCount();
        $withTags = Book::find()->joinWith('tags')->where(['books.id' => 1])->all();
        self::assertCount(1, $withTags);
        self::assertSame(['php', 'db', 'testing'], array_map(static fn (Tag $t): string => $t->name, $withTags[0]->tags));
    }

    public function testAsArrayIndexByBatchAndEach(): void
    {
        $this->warmSchemas();

        $rows = Book::find()->with('author')->orderBy(['id' => 'ASC'])->asArray()->all();
        self::assertIsArray($rows[0]);
        self::assertSame('Alpha', $rows[0]['title']);
        self::assertSame('Alice', $rows[0]['author']['name']);
        self::assertNull($rows[4]['author']);

        $plain = Book::find()->orderBy(['id' => 'ASC'])->asArray()->all();
        self::assertIsArray($plain[0]);
        self::assertSame('Alpha', $plain[0]['title']);

        $indexed = Book::find()->indexBy('id')->orderBy(['id' => 'ASC'])->all();
        self::assertSame([1, 2, 3, 4, 5], array_keys($indexed));
        self::assertSame('Gamma', $indexed[3]->title);

        $byTitle = Book::find()->indexBy(static fn (Book $book): string => $book->title)->all();
        self::assertArrayHasKey('Alpha', $byTitle);
        self::assertSame(1, $byTitle['Alpha']->id);

        $arrayIndexed = Book::find()->asArray()->indexBy('id')->orderBy(['id' => 'ASC'])->all();
        self::assertSame('Delta', $arrayIndexed[4]['title']);

        // plain Query::indexBy
        $queryRows = $this->db->createQuery()->select('*')->from('books')->indexBy('id')->orderBy(['id' => 'ASC'])->all();
        self::assertSame([1, 2, 3, 4, 5], array_keys($queryRows));
        self::assertSame('Alpha', $queryRows[1]['title']);

        // batch: cursor by primary key
        $batches = [];
        foreach (Book::find()->batch(2) as $batch) {
            $batches[] = array_map(static fn (Book $book): int => $book->id, array_values($batch));
        }
        self::assertSame([[1, 2], [3, 4], [5]], $batches);

        // batch with indexBy preserves keys
        $indexedBatches = [];
        foreach (Book::find()->indexBy('id')->batch(2) as $batch) {
            $indexedBatches[] = array_keys($batch);
        }
        self::assertSame([[1, 2], [3, 4], [5]], $indexedBatches);

        // each yields models one by one
        $ids = [];
        foreach (Book::find()->each(2) as $book) {
            self::assertInstanceOf(Book::class, $book);
            $ids[] = $book->id;
        }
        self::assertSame([1, 2, 3, 4, 5], $ids);

        // each with asArray yields arrays
        $first = null;
        foreach (Book::find()->asArray()->each(2) as $row) {
            $first = $row;
            break;
        }
        self::assertIsArray($first);
        self::assertSame('Alpha', $first['title']);
    }

    public function testRelationHelperMethodsAndLegacyGetterFallback(): void
    {
        $book = Book::findOne(1);
        self::assertNotNull($book);

        self::assertFalse($book->isRelationPopulated('author'));
        $fake = new Author();
        $book->setRelated('author', $fake);
        self::assertTrue($book->isRelationPopulated('author'));
        self::assertSame($fake, $book->getRelated('author'));
        $book->unsetRelation('author');
        self::assertFalse($book->isRelationPopulated('author'));

        // populated null relation must not trigger lazy loading
        $this->warmSchemas();
        $book->populateRelation('author', null);
        self::assertNull($book->author);
        self::assertSame(0, $this->db->getQueryCount());

        // getRelationQuery resolves Yii2-style getters
        $rel = $book->getRelationQuery('author');
        self::assertInstanceOf(ActiveQuery::class, $rel);
        self::assertTrue($rel->single);
        self::assertSame(['id' => 'author_id'], $rel->link);

        // legacy getter returning a model directly: still works (lazy fallback)
        $legacy = LegacyBook::find()->with('author')->orderBy(['id' => 'ASC'])->all();
        self::assertTrue($legacy[0]->isRelationPopulated('author'));
        self::assertSame('Alice', $legacy[0]->author?->name);
        self::assertNull($legacy[4]->author);
    }

    public function testGeneratedCrudEagerLoadsForeignKeyRelationColumns(): void
    {
        $hash = 'm18' . bin2hex(random_bytes(4));
        $namespace = "Oikaze\\Tests\\Generated\\{$hash}";
        $modelsDir = $this->tmpDir . '/models';

        $authorFile = (new \Oikaze\Soyokaze\ModelGenerator($this->db, $namespace . '\\models', $modelsDir))->generate('authors');
        $authorFile->write(true);
        require_once $authorFile->path;
        $bookFile = (new \Oikaze\Soyokaze\ModelGenerator($this->db, $namespace . '\\models', $modelsDir))->generate('books');
        $bookFile->write(true);
        require_once $bookFile->path;

        $bookClass = $namespace . '\\models\\Book';
        self::assertTrue(class_exists($bookClass));

        $crud = new \Oikaze\Soyokaze\CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $namespace . '\\controllers',
        );
        foreach ($crud->generate($bookClass) as $file) {
            $file->write(true);
            if (str_ends_with($file->path, 'Search.php') || str_ends_with($file->path, 'BooksController.php')) {
                require_once $file->path;
            }
        }

        $controller = (string) file_get_contents($this->tmpDir . '/controllers/BooksController.php');
        self::assertStringContainsString("->with(['author'])", $controller);

        $app = new Application(
            controllerNamespace: $namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [Connection::class => $this->db],
                'envPath' => false,
            ],
        );

        // warm schema cache + make sure GET works
        $response = $app->handle(RequestFactory::create('GET', '/books', ['Accept' => 'text/html']));
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertStringContainsString('Alpha', (string) $response->getBody());

        // constant query count (count + main + eager authors + filter dropdown), not 1 + N
        $this->db->resetQueryCount();
        $response2 = $app->handle(RequestFactory::create('GET', '/books', ['Accept' => 'text/html']));
        self::assertSame(200, $response2->getStatusCode());
        self::assertLessThanOrEqual(5, $this->db->getQueryCount());
    }
}

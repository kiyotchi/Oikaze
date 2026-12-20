<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\Post;
use Oikaze\Tests\Support\Models\User;
use Oikaze\Tests\Support\Models\SignupForm;
use PHPUnit\Framework\TestCase;

/**
 * M2 core acceptance: migration → registration (insert) → search, with
 * relations, on a real SQLite database (MySQL is covered by SQL-generation tests).
 */
final class DatabaseTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m2-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);

        $migrator = new Migrator($this->db, __DIR__ . '/../migrations/');
        $migrator->up();
    }

    protected function tearDown(): void
    {
        unset($this->db);
    }

    public function testMigrationAppliesOnce(): void
    {
        $migrator = new Migrator($this->db, __DIR__ . '/../migrations/');
        self::assertSame([], $migrator->up());
    }

    public function testSchemaIntrospection(): void
    {
        $schema = $this->db->getSchema()->getTableSchema('users');

        self::assertNotNull($schema);
        self::assertSame(['id', 'name', 'email', 'password_hash', 'status', 'created_at'], $schema->getColumnNames());
        self::assertSame(['id'], $schema->primaryKey);
        self::assertSame('integer', $schema->getColumn('id')?->phpType);
        self::assertSame('string', $schema->getColumn('name')?->phpType);
        self::assertSame(['uk_users_email'], $schema->indexes);
    }

    public function testUserRegistrationThenSearch(): void
    {
        User::setDb($this->db);
        Post::setDb($this->db);

        $user = new User();
        $user->name = 'Taro Yamada';
        $user->email = 'taro@example.com';
        $user->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $user->status = 1;

        self::assertTrue($user->save());
        self::assertSame(1, $user->id);
        self::assertFalse($user->isNewRecord());

        $found = User::find()->where(['email' => 'taro@example.com'])->one();
        self::assertNotNull($found);
        self::assertSame('Taro Yamada', $found->name);
        self::assertSame(1, $found->id);

        // search by primary key
        self::assertSame('Taro Yamada', User::findOne(1)?->name);
        self::assertNull(User::findOne(999));
    }

    public function testValidationBlocksDuplicateEmail(): void
    {
        User::setDb($this->db);
        Post::setDb($this->db);


        $first = new User();
        $first->name = 'A';
        $first->email = 'dup@example.com';
        self::assertTrue($first->save());

        $second = new User();
        $second->name = 'B';
        $second->email = 'dup@example.com';
        self::assertFalse($second->save());
        self::assertArrayHasKey('email', $second->getErrors());
    }

    public function testFormModelLoadAndValidation(): void
    {
        $form = new SignupForm();
        self::assertTrue($form->load(['SignupForm' => ['name' => 'Ai']], 'SignupForm'));
        self::assertSame('Ai', $form->name);
        self::assertTrue($form->load(['name' => 'Ai', 'email' => 'bad-email', 'password' => 'short', 'passwordConfirm' => 'other']));
        self::assertFalse($form->validate());

        self::assertArrayHasKey('email', $form->getErrors());
        self::assertStringContainsString('有効なメールアドレス', $form->getFirstErrors()['email']);

        $form = new SignupForm();
        $form->load(['name' => 'Ai', 'email' => 'ai@example.com', 'password' => 'longpassword', 'passwordConfirm' => 'longpassword']);
        self::assertTrue($form->validate());

        self::assertSame('ai@example.com', $form->email);
    }

    public function testUpdateOnlyDirtyColumns(): void
    {
        User::setDb($this->db);
        Post::setDb($this->db);

        $user = new User();
        $user->name = 'Before';
        $user->email = 'dirty@example.com';
        $user->save();

        $user->name = 'After';
        self::assertSame(['name'], array_keys($user->getDirtyAttributes()));
        self::assertTrue($user->save());

        $reloaded = User::findOne($user->id);
        self::assertSame('After', $reloaded?->name);

        // second save without changes should not issue UPDATE
        self::assertTrue($reloaded->save());
    }

    public function testRelations(): void
    {
        User::setDb($this->db);
        Post::setDb($this->db);

        $user = new User();
        $user->name = 'Author';
        $user->email = 'author@example.com';
        $user->save();

        $post = new Post();
        $post->user_id = $user->id;
        $post->title = 'Hello Oikaze';
        $post->body = 'Content';
        $post->published = true;
        $post->save();

        $posts = $user->posts;
        self::assertIsArray($posts);
        self::assertCount(1, $posts);
        self::assertSame('Hello Oikaze', $posts[0]->title);

        $author = $posts[0]->author;
        self::assertInstanceOf(User::class, $author);
        self::assertSame('Author', $author->name);
    }

    public function testDelete(): void
    {
        User::setDb($this->db);
        Post::setDb($this->db);

        $post = new Post();
        $post->user_id = 1;
        $post->title = 'To be deleted';
        $post->save();
        $id = $post->id;

        self::assertTrue($post->delete());
        self::assertNull(Post::findOne($id));
    }

    public function testTransactionsRollback(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->db->transaction(function (): void {
            $this->db->createCommand()
                ->setSql("INSERT INTO users (name, email, status) VALUES ('Rollback', 'rb@example.com', 1)")
                ->execute();

            throw new \RuntimeException('rollback');
        });
    }

    public function testNestedTransactionUsesSavepoint(): void
    {
        $this->db->transaction(function (): void {
            $this->db->createCommand()
                ->setSql("INSERT INTO users (name, email, status) VALUES ('Outer', 'outer@example.com', 1)")
                ->execute();

            try {
                $this->db->transaction(function (): void {
                    $this->db->createCommand()
                        ->setSql("INSERT INTO users (name, email, status) VALUES ('Inner', 'inner@example.com', 1)")
                        ->execute();
                    throw new \RuntimeException('inner rollback');
                });
            } catch (\RuntimeException) {
                // inner rolled back, outer continues
            }

            $count = (int) $this->db->createQuery()
                ->select(['c' => 'COUNT(*)'])
                ->from('users')
                ->scalar();
            self::assertSame(1, $count);
        });

        $count = (int) $this->db->createQuery()->select(['c' => 'COUNT(*)'])->from('users')->scalar();
        self::assertSame(1, $count);
    }
}

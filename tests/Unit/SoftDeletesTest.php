<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\SoftPost;
use PHPUnit\Framework\TestCase;

/**
 * M43: SoftDeletes trait — scope, soft/force delete, restore.
 */
final class SoftDeletesTest extends TestCase
{
    private ?Connection $db = null;

    protected function setUp(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m43-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
        SoftPost::setDb($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = null;
        SoftPost::setDb(new Connection(['dsn' => 'sqlite::memory:']));
    }

    private function post(string $title = 'draft'): SoftPost
    {
        $post = new SoftPost();
        $post->title = $title;
        self::assertTrue($post->insert());

        return $post;
    }

    public function testDeleteSoftMarksAndHides(): void
    {
        $post = $this->post('visible');
        $id = $post->id;
        self::assertFalse($post->trashed());

        self::assertTrue($post->delete());

        self::assertTrue($post->trashed());
        self::assertGreaterThan(0, (int) $post->getAttributeValue('deleted_at'));

        // default scope hides trashed rows
        self::assertNull(SoftPost::findOne($id));
        self::assertSame(0, SoftPost::find()->count());
        self::assertNotNull(SoftPost::find()->withTrashed()->where(['id' => $id])->one());
        self::assertNotNull(SoftPost::find()->onlyTrashed()->where(['id' => $id])->one());
        self::assertNull(SoftPost::find()->onlyTrashed()->where(['id' => 12345])->one());
    }

    public function testRestoreBringsRowBack(): void
    {
        $post = $this->post();
        $id = $post->id;
        $post->delete();
        self::assertNull(SoftPost::findOne($id));

        self::assertTrue($post->restore());
        self::assertFalse($post->trashed());
        self::assertNull($post->getAttributeValue('deleted_at'));
        self::assertNotNull(SoftPost::findOne($id));
    }

    public function testDeleteIsIdempotent(): void
    {
        $post = $this->post();
        $firstStamp = null;
        self::assertTrue($post->delete());
        $firstStamp = $post->getAttributeValue('deleted_at');
        usleep(1_100_000); // 1s+ so time() advances on unix timestamp columns
        self::assertTrue($post->delete()); // second delete keeps the first stamp
        self::assertSame($firstStamp, $post->getAttributeValue('deleted_at'));
    }

    public function testForceDeletePhysicallyRemoves(): void
    {
        $post = $this->post('gone');
        $id = $post->id;

        self::assertTrue($post->forceDelete());

        self::assertNull(SoftPost::find()->withTrashed()->where(['id' => $id])->one());
        self::assertSame(0, SoftPost::find()->withTrashed()->count());
    }

    public function testMixedRowsOnlyTrashFilter(): void
    {
        $a = $this->post('a');
        $b = $this->post('b');
        $a->delete();

        $visible = SoftPost::find()->all();
        self::assertCount(1, $visible);
        self::assertSame('b', $visible[0]->title);

        $trashedOnly = SoftPost::find()->onlyTrashed()->all();
        self::assertCount(1, $trashedOnly);
        self::assertSame('a', $trashedOnly[0]->title);

        // findAll (which uses find()) respects the scope too
        self::assertCount(1, SoftPost::findAll());
        // findOne on a trashed id returns null; withTrashed finds it
        self::assertNull(SoftPost::findOne(['title' => 'a']));
        self::assertSame(2, SoftPost::find()->withTrashed()->count());  // a(trashed) + b(visible)
        unset($b);
    }

}

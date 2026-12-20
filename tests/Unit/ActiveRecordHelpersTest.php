<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Db\StaleObjectException;
use Oikaze\Tests\Support\Models\Inventory;
use Oikaze\Tests\Support\Models\Post;
use Oikaze\Tests\Support\Models\User;
use PHPUnit\Framework\TestCase;

/**
 * M27 AR helpers: updateAll / deleteAll / updateCounters / updateAllCounters /
 * refresh / optimistic locking.
 */
final class ActiveRecordHelpersTest extends TestCase
{
    private ?Connection $db = null;

    protected function setUp(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m27-ar-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        User::setDb($this->db);
        Post::setDb($this->db);
        Inventory::setDb($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = null;
    }

    private function seedInventory(): Inventory
    {
        $item = new Inventory();
        $item->name = 'widget';
        $item->quantity = 10;
        $item->version = 1;
        $item->insert();

        return $item;
    }

    public function testUpdateAllAndDeleteAll(): void
    {
        $this->seedInventory();
        $gadget = new Inventory();
        $gadget->name = 'gadget';
        $gadget->insert();
        $other = new Inventory();
        $other->name = 'doohickey';
        $other->insert();

        // hash condition
        $rows = Inventory::updateAll(['quantity' => 99], ['name' => 'widget']);
        self::assertSame(1, $rows);
        self::assertSame(99, Inventory::findOne(['name' => 'widget'])->quantity);

        // string condition + params
        $rows = Inventory::updateAll(
            ['quantity' => 50],
            'name = :name',
            ['name' => 'gadget'],
        );
        self::assertSame(1, $rows);
        self::assertSame(50, Inventory::findOne(['name' => 'gadget'])->quantity);

        // no condition = every row (Yii2 semantics)
        $rows = Inventory::updateAll(['quantity' => 1]);
        self::assertSame(3, $rows);

        // deleteAll
        $rows = Inventory::deleteAll(['name' => 'widget']);
        self::assertSame(1, $rows);
        self::assertNull(Inventory::findOne(['name' => 'widget']));

        $rows = Inventory::deleteAll('quantity > :q', ['q' => -1]);
        self::assertSame(2, $rows);
        self::assertSame([], Inventory::find()->all());
    }

    public function testUpdateCounters(): void
    {
        $item = $this->seedInventory();
        $id = $item->id;

        self::assertTrue($item->updateCounters(['quantity' => 5]));
        self::assertSame(15, $item->quantity);   // in-memory sync

        $fresh = Inventory::findOne($id);
        self::assertSame(15, $fresh->quantity);

        // negative delta
        $item->updateCounters(['quantity' => -3]);
        self::assertSame(12, Inventory::findOne($id)->quantity);

        // updateAllCounters
        $rows = Inventory::updateAllCounters(['quantity' => 2], ['name' => 'widget']);
        self::assertSame(1, $rows);
        self::assertSame(14, (int) Inventory::findOne($id)->quantity);
    }

    public function testRefresh(): void
    {
        $item = $this->seedInventory();
        $id = $item->id;

        // an external update happens behind our back
        Inventory::updateAll(['quantity' => 777], ['id' => $id]);

        self::assertTrue($item->refresh());
        self::assertSame(777, $item->quantity);

        // deleted row → false
        Inventory::deleteAll(['id' => $id]);
        self::assertFalse($item->refresh());
    }

    public function testOptimisticLockBumpsVersion(): void
    {
        $item = $this->seedInventory();
        $id = $item->id;
        self::assertSame(1, $item->version);

        $item->quantity = 20;
        $item->update();

        $fresh = Inventory::findOne($id);
        self::assertSame(2, $fresh->version);
        self::assertSame(20, $fresh->quantity);
    }

    public function testOptimisticLockConflictThrows(): void
    {
        $item = $this->seedInventory();
        $id = $item->id;

        // a second model loads the same row and updates first
        $stale = Inventory::findOne($id);
        $concurrent = Inventory::findOne($id);
        $concurrent->quantity = 33;
        $concurrent->update();

        // the stale model still carries version = 1 → conflict
        $stale->quantity = 44;
        try {
            $stale->update();
            self::fail('A stale update must throw StaleObjectException.');
        } catch (StaleObjectException $e) {
            self::assertStringContainsString('outdated', $e->getMessage());
        }

        // after refresh() the stale model can update again
        self::assertTrue($stale->refresh());
        self::assertSame(33, $stale->quantity);
        $stale->quantity = 44;
        $stale->update();
        self::assertSame(44, (int) Inventory::findOne($id)->quantity);
    }

    public function testModelWithoutLockIsUnaffected(): void
    {
        $user = new User();
        $user->name = 'Taro';
        $user->email = 'taro-m27@example.com';
        $user->password_hash = 'x';
        $user->status = 1;
        $user->insert();

        $post = new Post();
        $post->user_id = $user->id;
        $post->title = 'hello';
        $post->body = 'world';
        $post->insert();

        $loaded = Post::findOne($post->id);
        $loaded->title = 'changed';
        $loaded->update();   // no version column → plain path

        self::assertSame('changed', Post::findOne($post->id)->title);
    }
}

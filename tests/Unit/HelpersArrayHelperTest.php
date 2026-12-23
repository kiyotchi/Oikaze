<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\ArrayHelper;
use PHPUnit\Framework\TestCase;

/**
 * M64: ArrayHelper test.
 */
final class HelpersArrayHelperTest extends TestCase
{
    public function testGetValueWithDotNotation(): void
    {
        $array = ['profile' => ['name' => 'Ada'], 'age' => 36];

        self::assertSame('Ada', ArrayHelper::getValue($array, 'profile.name'));
        self::assertSame(36, ArrayHelper::getValue($array, 'age'));
        self::assertNull(ArrayHelper::getValue($array, 'profile.missing'));
        self::assertSame('fallback', ArrayHelper::getValue($array, 'profile.missing', 'fallback'));
    }

    public function testGetValueWithArrayPath(): void
    {
        $array = ['profile' => ['website.url' => 'https://example.com']];

        // Array form allows keys containing dots.
        self::assertSame('https://example.com', ArrayHelper::getValue($array, ['profile', 'website.url']));
        self::assertNull(ArrayHelper::getValue($array, ['profile', 'nope']));
    }

    public function testGetValueWithClosure(): void
    {
        $array = ['a' => 1, 'b' => 2];

        self::assertSame(3, ArrayHelper::getValue($array, fn (array $a) => $a['a'] + $a['b']));
    }

    public function testSetValueCreatesNestedArrays(): void
    {
        $array = [];
        ArrayHelper::setValue($array, 'profile.name', 'Ada');
        // Array form segments are literal keys (dot-safe).
        ArrayHelper::setValue($array, ['profile', 'website.url'], 'https://example.com');
        ArrayHelper::setValue($array, 'profile.roles', ['admin']);

        self::assertSame(
            ['profile' => ['name' => 'Ada', 'website.url' => 'https://example.com', 'roles' => ['admin']]],
            $array,
        );
    }

    public function testRemoveWithDotNotation(): void
    {
        $array = ['profile' => ['name' => 'Ada', 'age' => 36]];

        self::assertSame(36, ArrayHelper::remove($array, 'profile.age'));
        self::assertSame(['profile' => ['name' => 'Ada']], $array);
        self::assertNull(ArrayHelper::remove($array, 'profile.nothing'));
        self::assertSame('x', ArrayHelper::remove($array, 'profile.nothing', 'x'));
    }

    public function testExists(): void
    {
        $array = ['profile' => ['name' => 'Ada', 'empty' => null]];

        self::assertTrue(ArrayHelper::exists($array, 'profile.name'));
        self::assertTrue(ArrayHelper::exists($array, 'profile.empty'));
        self::assertFalse(ArrayHelper::exists($array, 'profile.missing'));
        self::assertFalse(ArrayHelper::exists($array, 'profile.missing.child'));
    }

    public function testIndex(): void
    {
        $rows = [
            ['id' => 1, 'name' => 'Ada'],
            ['id' => 2, 'name' => 'Bob'],
        ];

        self::assertSame(
            [1 => ['id' => 1, 'name' => 'Ada'], 2 => ['id' => 2, 'name' => 'Bob']],
            ArrayHelper::index($rows, 'id'),
        );
    }

    public function testIndexWithGroup(): void
    {
        $rows = [
            ['id' => 1, 'role' => 'admin'],
            ['id' => 2, 'role' => 'member'],
            ['id' => 3, 'role' => 'admin'],
        ];

        $result = ArrayHelper::index($rows, 'id', 'role');
        self::assertSame([1, 3], array_keys($result['admin']));
        self::assertSame([2], array_keys($result['member']));
    }

    public function testGetColumn(): void
    {
        $rows = [['u' => ['name' => 'Ada']], ['u' => ['name' => 'Bob']]];

        self::assertSame(['Ada', 'Bob'], ArrayHelper::getColumn($rows, 'u.name', false));
        self::assertSame([0 => 'Ada', 1 => 'Bob'], ArrayHelper::getColumn($rows, 'u.name'));
    }

    public function testMap(): void
    {
        $users = [
            ['id' => 1, 'name' => 'Ada', 'role' => 'admin'],
            ['id' => 2, 'name' => 'Bob', 'role' => 'admin'],
            ['id' => 3, 'name' => 'Carol', 'role' => 'member'],
        ];

        self::assertSame([1 => 'Ada', 2 => 'Bob', 3 => 'Carol'], ArrayHelper::map($users, 'id', 'name'));

        $grouped = ArrayHelper::map($users, 'id', 'name', 'role');
        self::assertSame(['admin' => [1 => 'Ada', 2 => 'Bob'], 'member' => [3 => 'Carol']], $grouped);
    }

    public function testMapKeepsWholeRowsWithoutTarget(): void
    {
        $rows = [['id' => 1, 'n' => 'a']];

        self::assertSame([1 => ['id' => 1, 'n' => 'a']], ArrayHelper::map($rows, 'id'));
    }

    public function testMerge(): void
    {
        self::assertSame(
            ['a' => ['x' => 1, 'y' => 2]],
            ArrayHelper::merge(['a' => ['x' => 1]], ['a' => ['y' => 2]]),
        );
        self::assertSame(['a', 'b', 'b', 'c'], ArrayHelper::merge(['a', 'b'], ['b', 'c']));
        self::assertSame(
            ['a' => ['x' => 2]],
            ArrayHelper::merge(['a' => ['x' => 1]], ['a' => ['x' => 2]]),
        );
    }

    public function testMultisort(): void
    {
        $rows = [
            ['name' => 'Bob', 'age' => 30],
            ['name' => 'Ada', 'age' => 30],
            ['name' => 'Carol', 'age' => 20],
        ];

        $result = ArrayHelper::multisortCopy($rows, 'age', SORT_ASC);
        // multisortCopy keeps original keys, so compare via a reindexed view.
        self::assertSame(['Carol', 'Bob', 'Ada'], array_column($result, 'name'));

        $result = ArrayHelper::multisortCopy($rows, ['age', 'name'], [SORT_DESC, SORT_ASC]);
        self::assertSame(['Ada', 'Bob', 'Carol'], array_column($result, 'name'));

        $result = ArrayHelper::multisortCopy($rows, ['age', 'name'], [SORT_ASC, SORT_DESC]);
        // age ASC ties -> name DESC: Bob before Ada.
        self::assertSame(['Carol', 'Bob', 'Ada'], array_column($result, 'name'));
        self::assertSame([2, 0, 1], array_keys($result));

        $byName = ArrayHelper::multisortCopy($rows, fn (array $r) => $r['name']);
        self::assertSame(['Ada', 'Bob', 'Carol'], array_column($byName, 'name'));
    }

    public function testMultisortInPlacePreservesKeys(): void
    {
        $rows = [2 => ['n' => 'b'], 1 => ['n' => 'a']];

        $copy = ArrayHelper::multisortCopy($rows, 'n');
        self::assertSame([1, 2], array_keys($copy));
        self::assertSame(['n' => 'a'], $copy[1]);
        // In-place variant mutates the argument.
        ArrayHelper::multisort($rows, 'n');
        self::assertSame([1 => ['n' => 'a'], 2 => ['n' => 'b']], $rows);
    }

    public function testGroup(): void
    {
        $posts = [
            ['category' => 'tech', 'title' => 'a'],
            ['category' => 'life', 'title' => 'b'],
            ['category' => 'tech', 'title' => 'c'],
        ];

        $grouped = ArrayHelper::group($posts, 'category');
        self::assertSame(2, count($grouped['tech']));
        self::assertSame(1, count($grouped['life']));

        $grouped = ArrayHelper::group($posts, 'category', true);
        self::assertSame([0 => ['category' => 'tech', 'title' => 'a'], 2 => ['category' => 'tech', 'title' => 'c']], $grouped['tech']);
    }

    public function testIn(): void
    {
        self::assertTrue(ArrayHelper::in(1, [1, 2]));
        self::assertFalse(ArrayHelper::in('1', [1, 2], true));
        self::assertTrue(ArrayHelper::in('1', [1, 2], false));
        self::assertSame(ArrayHelper::in('x', [1]), ArrayHelper::contains('x', [1]));
    }

    public function testIsAssociativeAndIndexed(): void
    {
        self::assertTrue(ArrayHelper::isAssociative(['a' => 1]));
        self::assertTrue(ArrayHelper::isAssociative(['a' => 1, 2 => 'b'], false));
        self::assertFalse(ArrayHelper::isAssociative(['a', 'b']));
        self::assertTrue(ArrayHelper::isIndexed(['a', 'b']));
        self::assertTrue(ArrayHelper::isIndexed([], true));
        self::assertFalse(ArrayHelper::isIndexed(['a' => 1, 'b' => 2]));
        self::assertFalse(ArrayHelper::isIndexed([1 => 'a', 2 => 'b'], true));
        self::assertTrue(ArrayHelper::isIndexed([1 => 'a', 2 => 'b'], false));
    }

    public function testFilter(): void
    {
        $conf = [
            'app' => ['name' => 'demo', 'params' => ['a' => 1, 'b' => 2]],
            'db' => ['dsn' => 'x', 'password' => 'secret'],
        ];

        $only = ArrayHelper::filter($conf, ['only' => ['app.params.*']]);
        self::assertSame(['params' => ['a' => 1, 'b' => 2]], $only['app']);
        self::assertArrayNotHasKey('db', $only);

        $except = ArrayHelper::filter($conf, ['except' => ['db.password']]);
        self::assertArrayNotHasKey('password', $except['db']);
        self::assertSame('x', $except['db']['dsn']);
    }

    public function testToObjectToArray(): void
    {
        $value = (object) ['name' => 'Ada', 'nested' => (object) ['deep' => 1]];

        self::assertSame(['name' => 'Ada', 'nested' => ['deep' => 1]], ArrayHelper::toArray($value));

        $traversable = new \ArrayIterator(['a' => 1, 'b' => new \ArrayIterator(['c' => 2])]);

        self::assertSame(['a' => 1, 'b' => ['c' => 2]], ArrayHelper::toArray($traversable));
    }

    public function testToArrayWithJsonSerializableAndScalar(): void
    {
        self::assertSame(['x' => 1], ArrayHelper::toArray(new class () implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                return ['x' => 1];
            }
        }));
        self::assertSame([7], ArrayHelper::toArray(7));
    }

    public function testGetValueWithArrayAccess(): void
    {
        $access = new \ArrayObject(['profile' => ['name' => 'Ada']]);

        self::assertSame('Ada', ArrayHelper::getValue($access, 'profile.name'));
    }

    public function testAsArray(): void
    {
        self::assertSame(['a'], ArrayHelper::asArray(new \ArrayIterator(['a'])));
        self::assertSame([5], ArrayHelper::asArray(5));
        self::assertSame(['a' => 1], ArrayHelper::asArray(['a' => 1]));
    }
}

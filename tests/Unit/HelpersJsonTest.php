<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\Exception;
use Oikaze\Helpers\Json;
use Oikaze\Helpers\JsonExpression;
use PHPUnit\Framework\TestCase;

/**
 * M64: Json helper test.
 */
final class HelpersJsonTest extends TestCase
{
    public function testEncodeIsHtmlSafe(): void
    {
        $encoded = Json::encode('<script> & \'x\'');

        self::assertSame('"\u003Cscript\u003E \u0026 \u0027x\u0027"', $encoded);
        self::assertSame('<script> & \'x\'', Json::decode($encoded));
    }

    public function testEncodeDoesNotEscapeSlashesOrMultibyte(): void
    {
        self::assertSame('"https://example.com"', Json::encode('https://example.com'));
        self::assertSame('"\u65e5\u672c\u8a9e"', Json::encode('日本語'));
        self::assertSame('日本語', Json::decode(Json::encode('日本語')));
    }

    public function testEncodeScalarsAndNestedArrays(): void
    {
        self::assertSame('{"name":"Ada","tags":["a","b"]}', Json::encode(['name' => 'Ada', 'tags' => ['a', 'b']]));
        self::assertSame('true', Json::encode(true));
        self::assertSame('null', Json::encode(null));
        self::assertSame(1.5, Json::decode(Json::encode(1.5)));
    }

    public function testEncodeRawExpression(): void
    {
        self::assertSame(
            '{"data":{"raw":true}}',
            Json::encode(['data' => new JsonExpression(['raw' => true])]),
        );
    }

    public function testEncodeTraversableAndJsonSerializable(): void
    {
        self::assertSame('[1,2]', Json::encode(new \ArrayIterator([1, 2])));
        self::assertSame('{"x":1}', Json::encode(new class () implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                return ['x' => 1];
            }
        }));
    }

    public function testEncodeFailureThrows(): void
    {
        $this->expectException(Exception::class);

        Json::encode(['resource' => fopen('php://memory', 'rb')]);
    }

    public function testDecode(): void
    {
        self::assertSame(['name' => 'Ada'], Json::decode('{"name": "Ada"}'));
        $object = Json::decode('{"name": "Ada"}', false);
        self::assertInstanceOf(\stdClass::class, $object);
        self::assertSame('Ada', $object->name);
        self::assertSame([1, 2], Json::decode('[1, 2]'));
    }

    public function testDecodeInvalidReturnsNullOrThrows(): void
    {
        self::assertNull(Json::decode('{bad'));
        $this->expectException(Exception::class);

        Json::decode('{bad', true, true);
    }

    public function testErrorToString(): void
    {
        self::assertSame('No error', Json::errorToString(JSON_ERROR_NONE));
        self::assertSame('Syntax error', Json::errorToString(JSON_ERROR_SYNTAX));
    }
}

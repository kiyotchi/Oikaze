<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Helpers\Url;
use Oikaze\Web\Request;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M70: Url helper test.
 */
final class HelpersUrlTest extends TestCase
{
    protected function tearDown(): void
    {
        Request::setCurrent(null);
        parent::tearDown();
    }

    public function testToDelegatesToWebUrl(): void
    {
        self::assertSame('/static/path', Url::to('/static/path'));
        self::assertSame('https://example.com/x?y=1', Url::to('https://example.com/x', ['y' => 1]));
        self::assertSame('', Url::to([]));
    }

    public function testToRoute(): void
    {
        self::assertSame('/post/view', Url::toRoute('post/view')); // resolver 既定の leading slash
    }

    public function testCurrentFromRequestParams(): void
    {
        // queryParams carry the query (RequestFactory keeps explicit params there)
        Request::setCurrent(RequestFactory::create('GET', '/messages', [], ['page' => '1', 'author' => 'ada']));

        self::assertSame('/messages?page=1&author=ada', Url::current());
        self::assertSame('/messages?page=2&author=ada', Url::current(['page' => '2']));
        self::assertSame('/messages?author=ada', Url::current(['page' => null]));
        self::assertSame('/messages', Url::current(['page' => null, 'author' => null]));
    }

    public function testCurrentFallsBackToUriQuery(): void
    {
        // URI 自身の query string からの読み取り(queryParams 未設定の代替経路)
        Request::setCurrent(new ServerRequest('GET', 'https://example.dev/messages?tag=a+1'));

        self::assertSame('/messages?tag=a%201', Url::current()); // 再構築は RFC3986 エンコード
        self::assertSame('/messages?tag=a%201&x=9', Url::current(['x' => '9']));
    }

    public function testCurrentAbsolute(): void
    {
        Request::setCurrent(new ServerRequest('GET', 'https://example.com:8080/messages?x=1'));

        self::assertSame('https://example.com:8080/messages?x=1', Url::current([], true));
    }

    public function testBase(): void
    {
        Request::setCurrent(new ServerRequest('GET', 'https://example.com:8080/messages?x=1'));

        self::assertSame('https://example.com:8080', Url::base());

        Request::setCurrent(new ServerRequest('GET', '/no/host'));

        self::assertSame('', Url::base());

        // no request at all
        self::assertSame('', Url::base());
    }

    public function testCurrentWithoutRequest(): void
    {
        $this->expectException(\RuntimeException::class);
        Url::current();
    }

    public function testHome(): void
    {
        // UrlResolver 未設定では空ルートは resolver 経由で '/' になる
        $home = Url::home();

        self::assertSame('/', $home);
    }

    public function testIsRelative(): void
    {
        self::assertTrue(Url::isRelative('/messages'));
        self::assertTrue(Url::isRelative('messages/index'));
        self::assertFalse(Url::isRelative('https://example.com'));
        self::assertFalse(Url::isRelative('//cdn.example'));
        self::assertFalse(Url::isRelative('mailto:a@b'));
    }
}

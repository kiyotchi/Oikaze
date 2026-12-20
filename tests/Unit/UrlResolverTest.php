<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Web\UrlResolver;
use PHPUnit\Framework\TestCase;

final class UrlResolverTest extends TestCase
{
    private UrlResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new UrlResolver(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
        );
    }

    public function testRootResolvesToDefaultControllerIndex(): void
    {
        $resolved = $this->resolver->resolve('');

        self::assertSame(\Oikaze\Tests\controllers\SiteController::class, $resolved['class']);
        self::assertSame('index', $resolved['action']);
        self::assertSame([], $resolved['params']);
    }

    public function testControllerOnly(): void
    {
        $resolved = $this->resolver->resolve('site');

        self::assertSame(\Oikaze\Tests\controllers\SiteController::class, $resolved['class']);
        self::assertSame('index', $resolved['action']);
    }

    public function testControllerAction(): void
    {
        $resolved = $this->resolver->resolve('site/about');

        self::assertSame('about', $resolved['action']);
        self::assertSame([], $resolved['params']);
    }

    public function testControllerActionWithId(): void
    {
        $resolved = $this->resolver->resolve('post/view/1');

        self::assertSame(\Oikaze\Tests\controllers\PostController::class, $resolved['class']);
        self::assertSame('view', $resolved['action']);
        self::assertSame(['1'], $resolved['params']);
    }

    public function testControllerWithPositionalIdAndNoAction(): void
    {
        $resolved = $this->resolver->resolve('post/5');

        self::assertSame('index', $resolved['action']);
        self::assertSame(['5'], $resolved['params']);
    }

    public function testUnknownControllerThrows(): void
    {
        $this->expectException(\Oikaze\Base\NotFoundException::class);

        $this->resolver->resolve('missing/nonexistent');
    }

    public function testUnknownActionFallsBackToIndexWithParams(): void
    {
        $resolved = $this->resolver->resolve('site/77');

        self::assertSame('index', $resolved['action']);
        self::assertSame(['77'], $resolved['params']);
    }
}

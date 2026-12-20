<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\Inflector;
use PHPUnit\Framework\TestCase;

final class InflectorTest extends TestCase
{
    public function testId2Camel(): void
    {
        self::assertSame('blogPost', Inflector::id2camel('blog-post'));
        self::assertSame('blogPost', Inflector::id2camel('blog_post', '_'));
    }

    public function testId2Pascal(): void
    {
        self::assertSame('BlogPost', Inflector::id2Pascal('blog-post'));
    }

    public function testCamel2Id(): void
    {
        self::assertSame('blog-post', Inflector::camel2id('blogPost'));
        self::assertSame('blog_post', Inflector::camel2id('blogPost', '_'));
    }
}

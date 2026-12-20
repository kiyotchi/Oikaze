<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\NotFoundException;
use Oikaze\Tests\controllers\PostController;
use Oikaze\Tests\controllers\SiteController;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Url;
use Oikaze\Web\UrlResolver;
use Oikaze\Web\UrlRule;
use PHPUnit\Framework\TestCase;

/**
 * M21: URL rules, createUrl / parseRequest, suffix, Url helper and Controller helpers.
 */
final class UrlRoutingTest extends TestCase
{
    protected function tearDown(): void
    {
        Url::setResolver(null);
    }

    private function resolver(array $extra = []): UrlResolver
    {
        return new UrlResolver(...array_merge(
            ['controllerNamespace' => 'Oikaze\\Tests\\controllers'],
            $extra,
        ));
    }

    // ---- UrlRule ------------------------------------------------------------

    public function testUrlRuleParsesAndBuildsSimplePattern(): void
    {
        $rule = new UrlRule('post/<id:\d+>', 'post/view');

        self::assertSame(['route' => 'post/view', 'params' => ['id' => '42']], $rule->parseRequest('post/42'));
        self::assertSame(['route' => 'post/view', 'params' => ['id' => '42']], $rule->parseRequest('/post/42'));
        self::assertNull($rule->parseRequest('post/abc'));
        self::assertNull($rule->parseRequest('post/42/extra'));
        self::assertNull($rule->parseRequest('articles/42'));

        self::assertSame('/post/42', $rule->createUrl('post/view', ['id' => 42]));
        self::assertSame('/post/42?q=a%20b', $rule->createUrl('post/view', ['id' => 42, 'q' => 'a b']));
        self::assertNull($rule->createUrl('post/view', []));
        self::assertNull($rule->createUrl('post/list', ['id' => 42]));
    }

    public function testUrlRuleControllerActionPattern(): void
    {
        $rule = new UrlRule('<controller:\w+>/<action:\w+>', '<controller>/<action>');

        self::assertSame(['route' => 'site/about', 'params' => []], $rule->parseRequest('site/about'));
        self::assertNull($rule->parseRequest('site/about/extra'));

        self::assertSame('/post/view', $rule->createUrl('post/view'));
        self::assertSame('/post/view?id=5', $rule->createUrl('post/view', ['id' => 5]));
        self::assertNull($rule->createUrl('bad route', []));
    }

    public function testUrlRuleDefaultRegexEncodesAndDecodesValues(): void
    {
        $rule = new UrlRule('articles/<slug>', 'article/view');

        self::assertSame(['route' => 'article/view', 'params' => ['slug' => 'hello-world']], $rule->parseRequest('articles/hello-world'));
        self::assertNull($rule->parseRequest('articles/a/b'));

        self::assertSame('/articles/hello%20world', $rule->createUrl('article/view', ['slug' => 'hello world']));
        self::assertSame(
            ['route' => 'article/view', 'params' => ['slug' => 'hello world']],
            $rule->parseRequest('articles/hello%20world'),
        );
    }

    public function testUrlRuleDefaultsForMissingTokensAndRoutePlaceholders(): void
    {
        $rule = new UrlRule('post/<id:\d+>/<page:\d+>', 'post/index', ['page' => '1']);

        self::assertSame(
            ['route' => 'post/index', 'params' => ['id' => '42', 'page' => '2']],
            $rule->parseRequest('post/42/2'),
        );
        self::assertSame('/post/42/1', $rule->createUrl('post/index', ['id' => 42]));
        self::assertSame('/post/42/3', $rule->createUrl('post/index', ['id' => 42, 'page' => 3]));

        // default used for a route placeholder
        $routeDefault = new UrlRule('p/<id:\d+>', '<controller>/view', ['controller' => 'post']);
        self::assertSame(
            ['route' => 'post/view', 'params' => ['id' => '5']],
            $routeDefault->parseRequest('p/5'),
        );
        self::assertSame('/p/5', $routeDefault->createUrl('post/view', ['id' => 5]));
    }

    public function testUrlRuleComplexConstraints(): void
    {
        $rule = new UrlRule('archive/<year:\d{4}>/<slug:[a-z0-9-]+>', 'post/archive');

        self::assertSame(
            ['route' => 'post/archive', 'params' => ['year' => '2026', 'slug' => 'hello-world']],
            $rule->parseRequest('archive/2026/hello-world'),
        );
        self::assertNull($rule->parseRequest('archive/26/hello-world'));
        self::assertNull($rule->parseRequest('archive/2026/Hello'));
        self::assertSame('/archive/2026/hello-world', $rule->createUrl('post/archive', ['year' => 2026, 'slug' => 'hello-world']));
    }

    // ---- UrlResolver rules / suffix / fallback -----------------------------

    public function testResolverAppliesRulesInOrderBeforeConvention(): void
    {
        $resolver = $this->resolver([
            'rules' => [
                'post/<id:\d+>' => 'post/view',
                'post/<slug>' => 'post/list',
            ],
        ]);

        self::assertSame(
            ['route' => 'post/view', 'params' => ['id' => '42']],
            $resolver->parseRequest('/post/42'),
        );
        self::assertSame(
            ['route' => 'post/list', 'params' => ['slug' => 'hello']],
            $resolver->parseRequest('/post/hello'),
        );

        $resolved = $resolver->resolve('/post/42');
        self::assertSame(PostController::class, $resolved['class']);
        self::assertSame('post', $resolved['id']);
        self::assertSame('view', $resolved['action']);
        self::assertSame(['id' => '42'], $resolved['params']);

        $list = $resolver->resolve('/post/hello');
        self::assertSame('list', $list['action']);
        self::assertSame(['slug' => 'hello'], $list['params']);
    }

    public function testResolverAcceptsConfigArraysAndRuleInstances(): void
    {
        $resolver = $this->resolver([
            'rules' => [
                ['pattern' => 'post/<id:\d+>/<page:\d+>', 'route' => 'post/index', 'defaults' => ['page' => '1']],
                new UrlRule('articles/<slug>', 'article/view'),
            ],
        ]);

        self::assertSame(
            ['route' => 'post/index', 'params' => ['id' => '7', 'page' => '2']],
            $resolver->parseRequest('/post/7/2'),
        );
        self::assertSame(
            ['route' => 'article/view', 'params' => ['slug' => 'news']],
            $resolver->parseRequest('/articles/news'),
        );
        self::assertSame('/post/7/1', $resolver->createUrl('post/index', ['id' => 7]));
    }

    public function testResolverCreateUrlFallbackAndEncoding(): void
    {
        $resolver = $this->resolver([
            'rules' => ['post/<id:\d+>' => 'post/view'],
        ]);

        self::assertSame('/post/42', $resolver->createUrl('post/view', ['id' => 42]));
        self::assertSame('/site/about', $resolver->createUrl('site/about'));
        self::assertSame('/site', $resolver->createUrl('site'));
        self::assertSame('/post/5', $resolver->createUrl('post/view', ['id' => 5]));
        self::assertSame('/post/view', $resolver->createUrl('post/view'));
        self::assertSame('/post/view?foo=bar', $resolver->createUrl('post/view', ['foo' => 'bar']));
        self::assertSame('/site/about?q=a%20b', $resolver->createUrl('site/about', ['q' => 'a b']));
    }

    public function testSuffixAppliesToRulesFallbackAndParsing(): void
    {
        $resolver = $this->resolver([
            'suffix' => '.html',
            'rules' => ['post/<id:\d+>' => 'post/view'],
        ]);

        self::assertSame('/post/42.html', $resolver->createUrl('post/view', ['id' => 42]));
        self::assertSame('/post/42.html?foo=bar', $resolver->createUrl('post/view', ['id' => 42, 'foo' => 'bar']));

        self::assertSame(
            ['route' => 'post/view', 'params' => ['id' => '42']],
            $resolver->parseRequest('/post/42.html'),
        );
        self::assertSame('view', $resolver->resolve('/post/42.html')['action']);

        // fallback convention URL + parse (action and suffix stripped)
        self::assertSame('/site/about.html', $resolver->createUrl('site/about'));
        self::assertSame(
            ['route' => 'site/about', 'params' => []],
            $resolver->parseRequest('/site/about.html'),
        );
        $resolved = $resolver->resolve('/site/about.html');
        self::assertSame(SiteController::class, $resolved['class']);
        self::assertSame('about', $resolved['action']);
    }

    public function testPrettyUrlDisabledUsesREnQueryParameter(): void
    {
        $resolver = $this->resolver([
            'enablePrettyUrl' => false,
            'scriptName' => '/index.php',
            'rules' => ['post/<id:\d+>' => 'post/view'],
        ]);

        self::assertSame('/index.php?r=post/view&id=42', $resolver->createUrl('post/view', ['id' => 42]));
        self::assertSame('/index.php?r=site/about', $resolver->createUrl('site/about'));

        $fromRequest = $resolver->parseRequest(RequestFactory::create('GET', '/index.php?r=post/view&id=42'));
        self::assertSame(['route' => 'post/view', 'params' => ['id' => '42']], $fromRequest);

        $fromString = $resolver->parseRequest('/index.php?r=post%2Fview&id=42&x=1');
        self::assertSame('post/view', $fromString['route']);
        self::assertSame('42', $fromString['params']['id']);
        self::assertSame('1', $fromString['params']['x']);

        $resolved = $resolver->resolveRequest(RequestFactory::create('GET', '/index.php?r=post/view&id=42'));
        self::assertSame(PostController::class, $resolved['class']);
        self::assertSame('view', $resolved['action']);
        self::assertSame(['id' => '42'], $resolved['params']);
    }

    public function testParseRequestFallsBackToConvention(): void
    {
        $resolver = $this->resolver();

        self::assertSame(['route' => 'site/index', 'params' => []], $resolver->parseRequest('/site'));
        self::assertSame(['route' => 'site/about', 'params' => []], $resolver->parseRequest('/site/about'));
        self::assertSame(['route' => 'post/view', 'params' => ['1']], $resolver->parseRequest('/post/view/1'));
        self::assertSame(['route' => 'post/index', 'params' => ['5']], $resolver->parseRequest('/post/5'));
    }

    public function testPathPrefixesAndClassMapRemainCompatibleWithRules(): void
    {
        $resolver = new UrlResolver(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            pathPrefixes: ['/api/' => 'Oikaze\\Tests\\controllers'],
            classMap: ['custom' => PostController::class],
            rules: ['post/<id:\d+>' => 'post/view'],
        );

        $prefixed = $resolver->resolve('/api/site/about');
        self::assertSame('about', $prefixed['action']);

        $mapped = $resolver->resolve('/custom/list');
        self::assertSame(PostController::class, $mapped['class']);
        self::assertSame('list', $mapped['action']);

        // rules still apply
        self::assertSame('view', $resolver->resolve('/post/42')['action']);
    }

    public function testRuleResolveErrorsForUnknownControllerOrAction(): void
    {
        $resolver = $this->resolver([
            'rules' => [
                'ghost/<id:\d+>' => 'missing/view',
                'bad/<id:\d+>' => 'post/nonexistent',
            ],
        ]);

        try {
            $resolver->resolve('/ghost/1');
            self::fail('Expected NotFoundException for missing controller');
        } catch (NotFoundException $e) {
            self::assertStringContainsString('controller', $e->getMessage());
        }

        try {
            $resolver->resolve('/bad/1');
            self::fail('Expected NotFoundException for missing action');
        } catch (NotFoundException $e) {
            self::assertStringContainsString('action', $e->getMessage());
        }
    }

    public function testAbsoluteUrlsUseConfiguredBaseUrl(): void
    {
        $resolver = $this->resolver([
            'baseUrl' => 'https://example.com',
            'suffix' => '.html',
            'rules' => ['post/<id:\d+>' => 'post/view'],
        ]);

        self::assertSame('/post/42.html', $resolver->createUrl('post/view', ['id' => 42]));
        self::assertSame('https://example.com/post/42.html', $resolver->createUrl('post/view', ['id' => 42], true));
        self::assertSame('https://example.com/site/about.html', $resolver->createUrl('site/about', [], true));
    }

    // ---- Application / Controller / Url helper ------------------------------

    public function testApplicationResolvesRuleRoutesWithNamedParameters(): void
    {
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'components' => [
                    UrlResolver::class => [
                        'class' => UrlResolver::class,
                        'controllerNamespace' => 'Oikaze\\Tests\\controllers',
                        'rules' => ['post/<id:\d+>' => 'post/view'],
                    ],
                ],
            ],
        );

        $response = $app->handle(RequestFactory::create('GET', '/post/42'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('View post #42', (string) $response->getBody());

        // Application registers its resolver with the Url helper
        self::assertSame('/post/42', Url::to('post/view', ['id' => 42]));
        self::assertSame('/post/42', Url::to(['post/view', 'id' => 42]));
    }

    public function testApplicationPrettyUrlDisabledWithQueryRoute(): void
    {
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'components' => [
                    UrlResolver::class => [
                        'class' => UrlResolver::class,
                        'controllerNamespace' => 'Oikaze\\Tests\\controllers',
                        'enablePrettyUrl' => false,
                    ],
                ],
            ],
        );

        $response = $app->handle(RequestFactory::create('GET', '/index.php?r=post/view&id=42'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('View post #42', (string) $response->getBody());

        self::assertSame('/index.php?r=post/view&id=42', Url::to('post/view', ['id' => 42]));
    }

    public function testUrlHelperForms(): void
    {
        Url::setResolver($this->resolver([
            'rules' => ['post/<id:\d+>' => 'post/view'],
        ]));

        self::assertSame('/post/42', Url::to('post/view', ['id' => 42]));
        self::assertSame('/post/42', Url::to(['post/view', 'id' => 42]));
        self::assertSame('/post/42?x=1', Url::to('post/view', ['id' => 42, 'x' => 1]));
        self::assertSame('/site/about', Url::toRoute('site/about'));
        self::assertSame('/fixed/path', Url::to('/fixed/path'));
        self::assertSame('/fixed/path?a=1', Url::to('/fixed/path', ['a' => 1]));
        self::assertSame('https://example.com/x', Url::to('https://example.com/x'));
        self::assertSame('#top', Url::to('#top'));
    }

    public function testControllerCreateUrlAndRedirectTo(): void
    {
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'components' => [
                    UrlResolver::class => [
                        'class' => UrlResolver::class,
                        'controllerNamespace' => 'Oikaze\\Tests\\controllers',
                        'rules' => ['post/<id:\d+>' => 'post/view'],
                    ],
                ],
            ],
        );
        $controller = new class ('test', $app) extends Controller {
        };

        self::assertSame('/post/42', $controller->createUrl('post/view', ['id' => 42]));
        self::assertSame('/site/about', $controller->createUrl('site/about'));

        $response = $controller->redirectTo('post/view', ['id' => 42]);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/post/42', $response->getHeaderLine('Location'));
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Base\Module;
use Oikaze\Base\NotFoundException;
use Oikaze\Tests\Support\Modules\Admin\Controllers\CustomUserController;
use Oikaze\Tests\Support\Modules\Admin\Controllers\DefaultController;
use Oikaze\Tests\Support\Modules\Admin\Controllers\ItemController;
use Oikaze\Tests\Support\Modules\Admin\Controllers\UserController;
use Oikaze\Tests\Support\Modules\AdminModule;
use Oikaze\Tests\Support\Modules\Shop\Controllers\ItemController as ShopItemController;
use Oikaze\Tests\Support\Modules\ShopModule;
use Oikaze\Web\Application;
use Oikaze\Web\UrlResolver;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    private function makeApp(array $shopExtra = []): Application
    {
        $adminViews = __DIR__ . '/../Support/Modules/Admin/Views';
        $shopViews = __DIR__ . '/../Support/Modules/Shop/Views';

        return new Application('app\\controllers', [
            'viewPath' => \dirname(__DIR__, 2) . '/views',
            'components' => [
                UrlResolver::class => [
                    'class' => UrlResolver::class,
                    'controllerNamespace' => 'app\\controllers',
                    'classMap' => ['admin/custom' => CustomUserController::class],
                    'rules' => ['admin/u/<id:\d+>' => 'admin/user/show'],
                ],
            ],
            'modules' => [
                'admin' => [
                    'class' => AdminModule::class,
                    'viewPath' => $adminViews,
                    'modules' => [
                        'shop' => [
                            'class' => ShopModule::class,
                            'viewPath' => $shopViews,
                        ] + $shopExtra,
                    ],
                ],
            ],
        ]);
    }

    public function testModuleRegistryAndLifecycle(): void
    {
        $app = $this->makeApp();

        $this->assertTrue($app->hasModule('admin'));
        $admin = $app->getModule('admin');
        $this->assertInstanceOf(AdminModule::class, $admin);
        $this->assertSame('admin', $admin->id);
        $this->assertTrue($admin->initialized);

        $this->assertTrue($admin->hasModule('shop'));
        $shop = $admin->getModule('shop');
        $this->assertInstanceOf(ShopModule::class, $shop);
        $this->assertSame('shop', $shop->id);
        $this->assertSame($admin, $shop->parent);

        $this->assertSame($shop, $app->getModule('admin/shop'));
        $this->assertFalse($app->hasModule('admin/missing'));
        $this->assertNull($app->getModule('admin/missing'));
        $this->assertSame(['admin'], array_keys($app->getModules()));
    }

    public function testModuleRootUsesDefaultController(): void
    {
        $app = $this->makeApp();

        $resolved = $app->urlResolver->resolve('/admin');
        $this->assertSame(DefaultController::class, $resolved['class']);
        $this->assertSame('default', $resolved['id']);
        $this->assertSame('index', $resolved['action']);
        $this->assertSame('admin', $resolved['module']);

        $response = $app->handle(new ServerRequest('GET', '/admin'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('admin-default', (string) $response->getBody());
    }

    public function testModuleControllerConventionResolution(): void
    {
        $app = $this->makeApp();

        $resolved = $app->urlResolver->resolve('/admin/user');
        $this->assertSame(UserController::class, $resolved['class']);
        $this->assertSame('user', $resolved['id']);
        $this->assertSame('index', $resolved['action']);
        $this->assertSame([], $resolved['params']);
        $this->assertSame('admin', $resolved['module']);

        $resolved = $app->urlResolver->resolve('/admin/user/show/5');
        $this->assertSame(UserController::class, $resolved['class']);
        $this->assertSame('show', $resolved['action']);
        $this->assertSame(['5'], $resolved['params']);
        $this->assertSame('admin', $resolved['module']);
    }

    public function testNestedModuleResolution(): void
    {
        $app = $this->makeApp();

        $resolved = $app->urlResolver->resolve('/admin/shop/item');
        $this->assertSame(ShopItemController::class, $resolved['class']);
        $this->assertSame('item', $resolved['id']);
        $this->assertSame('index', $resolved['action']);
        $this->assertSame('admin/shop', $resolved['module']);

        $resolved = $app->urlResolver->resolve('/admin/shop/item/show/9');
        $this->assertSame(ShopItemController::class, $resolved['class']);
        $this->assertSame('show', $resolved['action']);
        $this->assertSame(['9'], $resolved['params']);
        $this->assertSame('admin/shop', $resolved['module']);
    }

    public function testModuleViewPathAndLayoutAreApplied(): void
    {
        $app = $this->makeApp();

        $response = $app->handle(new ServerRequest('GET', '/admin/user'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ADMIN[user-index:users]', trim((string) $response->getBody()));
    }

    public function testNestedModuleInheritsParentLayout(): void
    {
        $app = $this->makeApp();

        $response = $app->handle(new ServerRequest('GET', '/admin/shop/item'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ADMIN[shop-item-index]', trim((string) $response->getBody()));
    }

    public function testNestedModuleOwnLayout(): void
    {
        $app = $this->makeApp(['layout' => 'shop']);

        $response = $app->handle(new ServerRequest('GET', '/admin/shop/item'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('SHOP[shop-item-index]', trim((string) $response->getBody()));
    }

    public function testModuleControllerReceivesModuleReference(): void
    {
        $app = $this->makeApp();

        $response = $app->handle(new ServerRequest('GET', '/admin/user/module'));
        $this->assertSame('module:admin', (string) $response->getBody());
    }

    public function testModuleRuleAndNamedParameters(): void
    {
        $app = $this->makeApp();

        $resolved = $app->urlResolver->resolve('/admin/u/5');
        $this->assertSame(UserController::class, $resolved['class']);
        $this->assertSame('show', $resolved['action']);
        $this->assertSame(['id' => '5'], $resolved['params']);
        $this->assertSame('admin', $resolved['module']);

        $parsed = $app->urlResolver->parseRequest('/admin/u/7');
        $this->assertSame('admin/user/show', $parsed['route']);
        $this->assertSame(['id' => '7'], $parsed['params']);

        $response = $app->handle(new ServerRequest('GET', '/admin/u/7'));
        $this->assertSame('ADMIN[user-show:7]', trim((string) $response->getBody()));
    }

    public function testParseRequestConventionIncludesModulePrefix(): void
    {
        $app = $this->makeApp();

        $parsed = $app->urlResolver->parseRequest('/admin/shop/item/show/4');
        $this->assertSame('admin/shop/item/show', $parsed['route']);
        $this->assertSame(['4'], $parsed['params']);
    }

    public function testCreateUrlForModuleRoutes(): void
    {
        $app = $this->makeApp();

        $this->assertSame('/admin/user/index', $app->urlResolver->createUrl('admin/user/index'));
        $this->assertSame(
            '/admin/shop/item/show?id=3',
            $app->urlResolver->createUrl('admin/shop/item/show', ['id' => 3]),
        );
        $this->assertSame('/admin/u/3', $app->urlResolver->createUrl('admin/user/show', ['id' => 3]));
    }

    public function testRestControllerCoexistsInsideModule(): void
    {
        $app = $this->makeApp();
        $resolver = $app->urlResolver;

        $cases = [
            ['GET', '/admin/item', 'index', []],
            ['POST', '/admin/item', 'create', []],
            ['GET', '/admin/item/5', 'view', ['5']],
            ['PUT', '/admin/item/5', 'update', ['5']],
            ['DELETE', '/admin/item/5', 'delete', ['5']],
        ];

        foreach ($cases as [$method, $path, $action, $params]) {
            $resolved = $resolver->resolve($path, $method);
            $this->assertSame(ItemController::class, $resolved['class'], "$method $path");
            $this->assertSame($action, $resolved['action'], "$method $path");
            $this->assertSame($params, $resolved['params'], "$method $path");
            $this->assertSame('admin', $resolved['module'], "$method $path");
        }
    }

    public function testClassMapCoexistsInsideModule(): void
    {
        $app = $this->makeApp();

        $resolved = $app->urlResolver->resolve('/admin/custom');
        $this->assertSame(CustomUserController::class, $resolved['class']);
        $this->assertSame('admin', $resolved['module']);

        $response = $app->handle(new ServerRequest('GET', '/admin/custom'));
        $this->assertSame('custom-user-index', (string) $response->getBody());
    }

    public function testUnknownModuleControllerThrowsNotFound(): void
    {
        $app = $this->makeApp();

        $this->expectException(NotFoundException::class);
        $app->urlResolver->resolve('/admin/nope');
    }

    public function testModuleClassApi(): void
    {
        $app = $this->makeApp();
        $admin = $app->getModule('admin');
        $this->assertNotNull($admin);
        $shop = $admin->getModule('shop');
        $this->assertNotNull($shop);

        $this->assertSame('admin', $admin->getLayout());
        $this->assertSame('admin', $shop->getLayout());

        $controller = $admin->createController('user');
        $this->assertInstanceOf(UserController::class, $controller);
        $this->assertSame($admin, $controller->module);

        $controller = $app->createModuleController('admin/shop', 'item');
        $this->assertInstanceOf(ShopItemController::class, $controller);
        $this->assertSame($shop, $controller->module);

        $module = new Module();
        $module->basePath = '/tmp/example-module';
        $this->assertSame('/tmp/example-module/views', $module->getViewPath());
        $module->viewPath = '/custom/views';
        $this->assertSame('/custom/views', $module->getViewPath());
    }

    public function testMissingModuleControllerInCreateController(): void
    {
        $app = $this->makeApp();
        $admin = $app->getModule('admin');
        $this->assertNotNull($admin);

        $this->expectException(NotFoundException::class);
        $admin->createController('missing');
    }
}

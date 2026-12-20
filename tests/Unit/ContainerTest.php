<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Di\Container;
use Oikaze\Di\InvalidConfigException;
use Oikaze\Tests\Support\ConfigurableService;
use Oikaze\Tests\Support\Database;
use Oikaze\Tests\Support\EventSpyComponent;
use Oikaze\Tests\Support\RecursiveService;
use Oikaze\Tests\Support\UserService;
use PHPUnit\Framework\TestCase;

final class ContainerTest extends TestCase
{
    public function testResolvesClassDependenciesFromContainer(): void
    {
        $container = new Container([
            Database::class => Database::class,
        ]);

        $service = $container->get(UserService::class);

        self::assertInstanceOf(UserService::class, $service);
        self::assertSame($service->db(), $container->get(Database::class));
    }

    public function testDefinitionArrayAppliesSettersAndProperties(): void
    {
        $container = new Container([
            'appUser' => ['class' => ConfigurableService::class, 'name' => 'oikaze', 'level' => 5],
        ]);

        $service = $container->get('appUser');

        self::assertSame('oikaze', $service->getName());
        self::assertSame(5, $service->level);
    }

    public function testObjectDefinitionIsShared(): void
    {
        $shared = new ConfigurableService();
        $container = new Container(['svc' => $shared]);

        self::assertSame($shared, $container->get('svc'));
    }

    public function testCreateAlwaysReturnsNewInstance(): void
    {
        $container = new Container();

        $a = $container->create(ConfigurableService::class, ['name' => 'a']);
        $b = $container->create(ConfigurableService::class, ['name' => 'b']);

        self::assertNotSame($a, $b);
        self::assertSame('a', $a->getName());
        self::assertSame('b', $b->getName());
    }

    public function testClosureDefinition(): void
    {
        $container = new Container([
            'value' => static fn () => 'closure-result',
        ]);

        self::assertSame('closure-result', $container->get('value'));
    }

    public function testMissingEntryThrows(): void
    {
        $this->expectException(\Psr\Container\NotFoundExceptionInterface::class);

        (new Container())->get('missing');
    }

    public function testCircularDependencyIsDetected(): void
    {
        $this->expectException(InvalidConfigException::class);

        (new Container())->get(RecursiveService::class);
    }

    public function testEventHandlersViaOnConfigKey(): void
    {
        $container = new Container([
            'component' => [
                'class' => EventSpyComponent::class,
                'on boot' => static function ($event) use (&$fired): void {
                    $fired = true;
                },
            ],
        ]);

        $component = $container->get('component');
        $component->trigger(new \Oikaze\Events\Event('boot', $component));

        self::assertTrue($fired);
    }
}

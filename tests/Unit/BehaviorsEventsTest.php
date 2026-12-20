<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\Uri;
use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\User;
use Oikaze\Base\Behavior;
use Oikaze\Base\Component;
use Oikaze\Base\UnknownPropertyException;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Events\AuthEvent;
use Oikaze\Events\Event;
use Oikaze\Events\EventDispatcher;
use Oikaze\Events\ExceptionEvent;
use Oikaze\Events\RequestEvent;
use Oikaze\Events\ResponseEvent;
use Oikaze\Tests\Support\Models\Article;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Session\ArraySession;
use PHPUnit\Framework\TestCase;

/**
 * M22: behaviors (Component delegation, AR behaviors) and PSR-14 EventDispatcher.
 */
final class BehaviorsEventsTest extends TestCase
{
    private Connection $db;

    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m22-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
        $this->db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/articles.sqlite']);
        $this->db->getPdo()->exec(
            'CREATE TABLE articles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                slug TEXT,
                created_at TEXT,
                updated_at TEXT,
                created_by INTEGER,
                updated_by INTEGER
            )',
        );
        ActiveRecord::setDb($this->db);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
            }
            @rmdir($this->tmpDir);
        }
    }

    // ---- Component / Behavior ----------------------------------------------

    private function component(): Component
    {
        return new class extends Component {
            public string $label = 'owner';
        };
    }

    private function pingBehavior(): PingBehavior
    {
        return new PingBehavior();
    }

    public function testBehaviorPropertyMethodAndEventDelegation(): void
    {
        $component = $this->component();
        $behavior = $this->pingBehavior();

        $component->attachBehavior('ping', $behavior);

        self::assertTrue($component->hasBehavior('ping'));
        self::assertSame($behavior, $component->getBehavior('ping'));
        self::assertSame($component, $behavior->owner);

        // property delegation (get/set)
        self::assertSame('default', $component->nickname);
        $component->nickname = 'changed';
        self::assertSame('changed', $behavior->nickname);
        self::assertSame('changed', $component->nickname);

        // method delegation
        self::assertSame('hi Bob from owner', $component->greet('Bob'));

        // event handlers declared in events() (method name and callable)
        $component->trigger(new Event('ping', $component));
        $component->trigger(new Event('pong', $component));
        self::assertSame(1, $behavior->pingCount);
        self::assertSame(1, $behavior->pongCount);
    }

    public function testAttachBehaviorByConfigArrayAndAsSyntax(): void
    {
        $component = $this->component();

        $component->configure([
            'as configured' => [
                'class' => PingBehavior::class,
                'nickname' => 'from-config',
            ],
        ]);

        self::assertTrue($component->hasBehavior('configured'));
        self::assertSame('from-config', $component->nickname);

        // class-name shorthand
        $component->attachBehavior('byclass', PingBehavior::class);
        self::assertTrue($component->hasBehavior('byclass'));
        self::assertInstanceOf(PingBehavior::class, $component->getBehavior('byclass'));
    }

    public function testDeclaredBehaviorsAreAttachedLazily(): void
    {
        $component = new class extends Component {
            public function behaviors(): array
            {
                return [
                    'lazy' => ['class' => PingBehavior::class, 'nickname' => 'lazy-nick'],
                ];
            }
        };

        // property access triggers ensureBehaviors()
        self::assertSame('lazy-nick', $component->nickname);
        self::assertTrue($component->hasBehavior('lazy'));
        self::assertSame('hi Ai', $component->greet('Ai'));
    }

    public function testDetachBehaviorRemovesPropertyMethodAndEventHandlers(): void
    {
        $component = $this->component();
        $behavior = $this->pingBehavior();
        $component->attachBehavior('ping', $behavior);

        self::assertSame('default', $component->nickname);
        $component->detachBehavior('ping');

        self::assertFalse($component->hasBehavior('ping'));
        self::assertNull($behavior->owner);

        // event handler was removed
        $component->trigger(new Event('ping', $component));
        self::assertSame(0, $behavior->pingCount);

        try {
            $component->nickname;
            self::fail('Expected UnknownPropertyException after detach');
        } catch (UnknownPropertyException) {
            self::assertTrue(true);
        }

        try {
            $component->greet('X');
            self::fail('Expected BadMethodCallException after detach');
        } catch (\BadMethodCallException) {
            self::assertTrue(true);
        }
    }

    public function testEventStopPropagationOnComponentTrigger(): void
    {
        $component = $this->component();
        $log = [];

        $component->on('ping', static function (Event $event) use (&$log): void {
            $log[] = 'first';
            $event->stopPropagation();
        });
        $component->on('ping', static function (Event $event) use (&$log): void {
            $log[] = 'second';
        });

        $event = new Event('ping', $component);
        self::assertFalse($event->isPropagationStopped());
        self::assertInstanceOf(\Psr\EventDispatcher\StoppableEventInterface::class, $event);

        $component->trigger($event);
        self::assertSame(['first'], $log);
        self::assertTrue($event->isPropagationStopped());
    }

    // ---- ActiveRecord behaviors --------------------------------------------

    public function testTimestampSluggableAndBlameableBehaviorsOnSave(): void
    {
        $article = new Article();
        $article->title = 'Hello World!';
        self::assertTrue($article->save());

        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $article->created_at);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $article->updated_at);
        self::assertSame('hello-world', $article->slug);
        self::assertSame(42, $article->created_by);
        self::assertSame(42, $article->updated_by);

        $createdAt = $article->created_at;

        // update: Timestamp overwrites updated_at, Sluggable regenerates after title change
        $article->setAttribute('updated_at', '2000-01-01 00:00:00');
        $article->title = 'Renamed Title';
        self::assertTrue($article->save());

        self::assertSame('renamed-title', $article->slug);
        self::assertSame($createdAt, $article->created_at);
        self::assertNotSame('2000-01-01 00:00:00', $article->updated_at);
        self::assertSame(42, $article->updated_by);

        // unique slug: same title gets -2, -3 (first article's slug is currently 'renamed-title')
        $second = new Article();
        $second->title = 'Renamed Title';
        self::assertTrue($second->save());
        self::assertSame('renamed-title-2', $second->slug);

        $third = new Article();
        $third->title = 'Renamed Title';
        self::assertTrue($third->save());
        self::assertSame('renamed-title-3', $third->slug);

        // manual slug on insert is respected
        $manual = new Article();
        $manual->title = 'Manual Title';
        $manual->slug = 'custom-slug';
        self::assertTrue($manual->save());
        self::assertSame('custom-slug', $manual->slug);
    }

    public function testSlugifyAndBlameableWithUser(): void
    {
        $behavior = new \Oikaze\Behaviors\SluggableBehavior();
        self::assertSame('hello-world', $behavior->slugify('  Hello, World!  '));
        self::assertSame('a-b-c', $behavior->slugify('A B C'));
        self::assertSame('', $behavior->slugify('!!!'));

        // Blameable configured with Auth\User
        $events = new EventDispatcher();
        $session = new ArraySession();
        $user = new User($session, '', $events);
        $identity = $this->identity(7);
        $user->login($identity);

        $blame = new \Oikaze\Behaviors\BlameableBehavior();
        $blame->user = $user;
        $article = new Article();
        $article->detachAllBehaviors(); // use only the Blameable behavior configured with Auth\User
        $article->attachBehavior('blame', $blame);
        $article->title = 'Blamed';
        self::assertTrue($article->save());
        self::assertSame(7, $article->created_by);
        self::assertSame(7, $article->updated_by);
    }

    // ---- PSR-14 EventDispatcher -------------------------------------------

    public function testEventDispatcherPriorityAndStoppableEvents(): void
    {
        $dispatcher = new EventDispatcher();
        self::assertInstanceOf(\Psr\EventDispatcher\EventDispatcherInterface::class, $dispatcher);
        $probe = new Event('x', $this);
        self::assertSame($probe, $dispatcher->dispatch($probe));

        $log = [];
        $dispatcher->listen(Event::class, static function (Event $e) use (&$log): void { $log[] = 'low'; }, -10);
        $dispatcher->listen(Event::class, static function (Event $e) use (&$log): void { $log[] = 'high'; }, 10);
        $dispatcher->listen(Event::class, static function (Event $e) use (&$log): void { $log[] = 'mid1'; });
        $dispatcher->listen(Event::class, static function (Event $e) use (&$log): void { $log[] = 'mid2'; });
        self::assertTrue($dispatcher->hasListeners(Event::class));

        $event = new Event('x', $this);
        $returned = $dispatcher->dispatch($event);
        self::assertSame($event, $returned);
        self::assertSame(['high', 'mid1', 'mid2', 'low'], $log);

        // stoppable: priority 10 stops before lower-priority listeners
        $log2 = [];
        $dispatcher2 = new EventDispatcher();
        $dispatcher2->listen(Event::class, static function (Event $e) use (&$log2): void {
            $log2[] = 'stopper';
            $e->stopPropagation();
        }, 10);
        $dispatcher2->listen(Event::class, static function (Event $e) use (&$log2): void { $log2[] = 'after'; });
        $dispatcher2->dispatch(new Event('x', $this));
        self::assertSame(['stopper'], $log2);
    }

    public function testEventDispatcherMatchesParentClass(): void
    {
        $dispatcher = new EventDispatcher();
        $seen = [];
        $dispatcher->listen(Event::class, static function (Event $e) use (&$seen): void { $seen[] = 'base'; });
        $dispatcher->listen(SubEvent::class, static function (Event $e) use (&$seen): void { $seen[] = 'sub'; });

        $dispatcher->dispatch(new SubEvent('sub', $this));
        self::assertSame(['base', 'sub'], $seen);
    }

    // ---- Application / Auth events ----------------------------------------

    public function testApplicationRequestResponseAndExceptionEvents(): void
    {
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: ['viewPath' => __DIR__ . '/../views', 'envPath' => false],
        );
        self::assertSame($app->events, $app->container->get(EventDispatcher::class));

        $log = [];
        $app->events->listen(RequestEvent::class, static function (RequestEvent $e) use (&$log): void {
            $log[] = 'request';
            if ($e->request->getUri()->getPath() === '/alias') {
                $e->request = $e->request->withUri(new Uri('/site/info'));
            }
        });
        $app->events->listen(ResponseEvent::class, static function (ResponseEvent $e) use (&$log): void {
            $log[] = 'response';
            $e->response = $e->response->withHeader('X-Event-Response', '1');
        });

        $response = $app->handle(RequestFactory::create('GET', '/alias'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('1', $response->getHeaderLine('X-Event-Response'));
        self::assertSame(['framework' => 'Oikaze'], json_decode((string) $response->getBody(), true));
        self::assertSame(['request', 'response'], $log);

        // ExceptionEvent can observe and override the ErrorHandler response
        $app2 = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: ['viewPath' => __DIR__ . '/../views', 'envPath' => false],
        );
        $seenException = null;
        $responseEventCalled = false;
        $app2->events->listen(ExceptionEvent::class, static function (ExceptionEvent $e) use (&$seenException): void {
            $seenException = $e->exception;
            $e->response = new Response(418, [], 'handled-by-event');
        });
        $app2->events->listen(ResponseEvent::class, static function () use (&$responseEventCalled): void {
            $responseEventCalled = true;
        });

        $errorResponse = $app2->handle(RequestFactory::create('GET', '/no/such/route'));
        self::assertSame(418, $errorResponse->getStatusCode());
        self::assertSame('handled-by-event', (string) $errorResponse->getBody());
        self::assertInstanceOf(\Oikaze\Base\NotFoundException::class, $seenException);
        self::assertTrue($responseEventCalled);
    }

    public function testAuthLoginAndLogoutEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $events = [];
        $dispatcher->listen(AuthEvent::class, static function (AuthEvent $e) use (&$events): void {
            $events[] = [$e->action, $e->identity?->getId(), $e->rememberMe];
        });

        $session = new ArraySession();
        $user = new User($session, '', $dispatcher);
        $cookies = [];
        $user->setCookie = static function (string $name, string $value) use (&$cookies): void {
            $cookies[$name] = $value;
        };
        $user->clearCookie = static function (string $name) use (&$cookies): void {
            unset($cookies[$name]);
        };

        $identity = $this->identity(9);
        $user->login($identity, true);
        self::assertSame([[AuthEvent::LOGIN, 9, true]], $events);
        self::assertArrayHasKey($user->cookieName, $cookies);

        $user->logout();
        self::assertSame([[AuthEvent::LOGIN, 9, true], [AuthEvent::LOGOUT, 9, false]], $events);
        self::assertArrayNotHasKey($user->cookieName, $cookies);
    }

    private function identity(int $id): IdentityInterface
    {
        return new class ($id) implements IdentityInterface {
            public function __construct(private readonly int $id)
            {
            }

            public static function findIdentity(int|string $id): ?static
            {
                return null;
            }

            public static function findIdentityByToken(string $token, ?string $type = null): ?static
            {
                return null;
            }

            public function getId(): int|string
            {
                return $this->id;
            }

            public function getAuthKey(): ?string
            {
                return 'auth-key';
            }

            public function validateAuthKey(string $authKey): bool
            {
                return $authKey === 'auth-key';
            }
        };
    }
}

/**
 * Test behavior: public property, method and two event handlers (method name + callable).
 */
final class PingBehavior extends Behavior
{
    public string $nickname = 'default';

    public int $pingCount = 0;

    public int $pongCount = 0;

    public function events(): array
    {
        return [
            'ping' => 'onPing',
            'pong' => [$this, 'onPong'],
        ];
    }

    public function onPing(Event $event): void
    {
        $this->pingCount++;
    }

    public function onPong(Event $event): void
    {
        $this->pongCount++;
    }

    public function greet(string $who): string
    {
        $owner = $this->owner;
        $label = '';
        if ($owner !== null) {
            try {
                $label = ' from ' . (string) $owner->get('label');
            } catch (UnknownPropertyException) {
                $label = '';
            }
        }

        return 'hi ' . $who . $label;
    }
}

final class SubEvent extends Event
{
}

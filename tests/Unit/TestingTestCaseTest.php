<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Testing\TestCase as OikazeTestCase;
use Oikaze\Tests\Support\Models\VerificationUser as IdentityUser;
use Oikaze\Web\MiddlewarePipeline;
use Oikaze\Web\SessionMiddleware;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M41: testing support — HTTP helpers, DB/auth assertions and fakes on the
 * Oikaze Testing\TestCase.
 */
final class TestingTestCaseTest extends OikazeTestCase
{
    protected function setUp(): void
    {
        $dbFile = sys_get_temp_dir() . '/oikaze-m41-' . bin2hex(random_bytes(4)) . '.sqlite';
        $db = new Connection(['dsn' => 'sqlite:' . $dbFile]);
        (new Migrator($db, __DIR__ . '/../migrations/'))->up();
        $this->useDb($db);
        IdentityUser::setDb($db);

        $this->runApp([
            'viewPath' => dirname(__DIR__, 2) . '/views',
            'middlewares' => [SessionMiddleware::class],
            'components' => [
                \Oikaze\Db\Connection::class => $db,
                \Oikaze\Web\UrlResolver::class => [
                    'class' => \Oikaze\Web\UrlResolver::class,
                    'controllerNamespace' => 'Oikaze\\Tests\\Support\\Controllers',
                    'classMap' => ['profile' => \Oikaze\Tests\Support\Controllers\ProfileController::class],
                ],
            ],
            'debug' => false,
        ], 'Oikaze\\Tests\\Support\\Controllers');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        IdentityUser::setDb(new Connection(['dsn' => 'sqlite::memory:']));
    }

    /** A controller that reads the authenticated user. */
    private function identityUser(): IdentityUser
    {
        $user = new IdentityUser();
        $user->name = 'Taro';
        $user->email = 'taro-' . bin2hex(random_bytes(3)) . '@example.com';
        $user->password_hash = 'x';
        $user->auth_key = 'k';
        $user->status = 1;
        $user->insert();

        return $user;
    }

    // ---- HTTP helpers ------------------------------------------------------------

    public function testHttpGetAndAssertions(): void
    {
        $response = $this->get('/site/index', ['Accept' => 'text/html'], ['from' => 'test']);
        $this->assertStatus($response, 200);
        $this->assertSee($response, 'site index');

        $html = $this->get('/site/dashboard');
                $dashboard = $this->get('/site/dashboard');
        $this->assertSee($dashboard, 'dashboard');
        $ordered = $this->get('/profile');
        $this->assertSeeInOrder($ordered, ['first-block', 'second-block']);
        $this->assertStatus($ordered, 200);
    }

    public function testPostBodyAndJsonHelpers(): void
    {
        $echo = $this->post('/echo', ['title' => 'x', 'body' => ['multi-value works']]);
        $this->assertStatus($echo, 200);
        $this->assertJsonPath($echo, 'title', 'x');
        $this->assertJsonPath($echo, 'body.0', 'multi-value works');

        $json = $this->postJson('/echo', ['title' => 'json']);
        $this->assertJsonPath($json, 'title', 'json');
        $this->assertStatus($json, 200);

        $put = $this->putJson('/echo', ['title' => 'put']);
        $this->assertJsonPath($put, 'title', 'put');
    }

    // ---- database assertions --------------------------------------------------------

    public function testDatabaseAssertions(): void
    {
        $this->assertDatabaseCount('verification_users', 0);
        $this->assertDatabaseMissing('verification_users', ['email' => 'nobody@example.com']);

        $this->identityUser();

        $this->assertDatabaseHas('verification_users', ['name' => 'Taro']);
        $this->assertDatabaseMissing('verification_users', ['name' => 'Nobody']);
        $this->assertDatabaseCount('verification_users', 1);
    }

    // ---- actingAs -----------------------------------------------------------------

    public function testActingAsLogsIdentityIntoRequests(): void
    {
        $response = $this->get('/echo/who-am-i');
        $this->assertStatus($response, 200);
        $this->assertSee($response, 'guest');

        $identity = $this->identityUser();
        $this->actingAs($identity);

        $response = $this->get('/echo/who-am-i');
        $this->assertStatus($response, 200);
        $this->assertSee($response, (string) $identity->getId());
    }

    // ---- fakes -------------------------------------------------------------------

    public function testFakeRecordsMailAndQueue(): void
    {
        $mail = $this->fakeMail();
        $queue = $this->fakeQueue();

        $response = $this->post('/echo/send-stuff');
        $this->assertStatus($response, 200);

        $mail->assertSentTo('target@example.com');
        $mail->assertSubjectContains('Hello');
        $mail->assertBodyContains('demo');
        $mail->assertSentTo('someone@else.example', 0);

        $queue->assertPushed(\Oikaze\Tests\Support\Jobs\SpyJob::class);
        $queue->assertPushed(
            \Oikaze\Tests\Support\Jobs\SpyJob::class,
            fn ($job) => $job->label === 'queued-label',
        );
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Auth\User;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\FakeUser;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\Web\Session\ArraySession;
use Oikaze\Web\Session\DbSession;
use PHPUnit\Framework\TestCase;

final class SessionAuthTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m4-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        FakeUser::$byId = [
            '7' => new FakeUser('7', 'taro'),
            'token-abc' => new FakeUser('7', 'taro'),
        ];
        FakeUser::$byId['7']->auth_key = 'auth-xyz-1';
        FakeUser::$byId['token-abc']->auth_key = 'auth-xyz-1';
    }

    // ---- session ----------------------------------------------------------

    public function testArraySessionBasics(): void
    {
        $session = new ArraySession();
        self::assertFalse($session->isStarted());
        $session->start();
        self::assertTrue($session->isStarted());

        $session->set('key', 'value');
        self::assertSame('value', $session->get('key'));
        self::assertSame('default', $session->get('missing', 'default'));
        self::assertTrue($session->has('key'));

        $session->remove('key');
        self::assertFalse($session->has('key'));

        $oldId = $session->id();
        self::assertTrue($session->regenerate());
        self::assertNotSame($oldId, $session->id());
    }

    public function testDbSessionRoundTrip(): void
    {
        $dbSession = new DbSession($this->db);

        $id = 'testsession' . bin2hex(random_bytes(4));
        self::assertTrue($dbSession->write($id, 'a:1:{s:3:"foo";s:3:"bar";}'));
        self::assertSame('a:1:{s:3:"foo";s:3:"bar";}', $dbSession->read($id));

        // overwrite
        self::assertTrue($dbSession->write($id, 'new data'));
        self::assertSame('new data', $dbSession->read($id));

        // expiry: write with short lifetime is not directly injectable; simulate by
        // moving the expire column back
        $this->db->createCommand()
            ->setSql('UPDATE session SET expire = :expire WHERE id = :id')
            ->bindValues(['expire' => time() - 10, 'id' => $id])
            ->execute();
        self::assertSame('', $dbSession->read($id));

        // gc removes expired rows
        self::assertTrue($dbSession->write($id . '2', 'data2'));
        $this->db->createCommand()
            ->setSql('UPDATE session SET expire = 1')
            ->execute();
        $removed = $dbSession->gc(1440);
        self::assertTrue($removed >= 1);
        self::assertSame('', $dbSession->read($id . '2'));
    }

    // ---- user login / logout ----------------------------------------------

    private function makeUser(ArraySession $session): User
    {
        return new User($session, FakeUser::class);
    }

    public function testLoginStoresIdentityInSession(): void
    {
        $session = new ArraySession();
        $user = $this->makeUser($session);

        self::assertTrue($user->isGuest());

        $user->login(FakeUser::$byId['7']);
        self::assertFalse($user->isGuest());
        self::assertSame('7', $user->getId());
        self::assertNotNull($user->getIdentity());

        // identity survives a fresh User on the same session
        $user2 = $this->makeUser($session);
        self::assertSame('taro', $user2->getIdentity()?->name);
    }

    public function testLogoutClearsIdentity(): void
    {
        $session = new ArraySession();
        $user = $this->makeUser($session);

        $user->login(FakeUser::$byId['7']);
        $user->logout();

        self::assertTrue($user->isGuest());
        self::assertNull((new User($session, FakeUser::class))->getIdentity());
    }

    public function testAutoLoginCookieRestoresSession(): void
    {
        $session = new ArraySession();
        $cookies = [];

        $user = $this->makeUser($session);
        $user->cookieSecret = 'test-secret';
        $user->setCookie = function (string $name, string $value, array $options) use (&$cookies): void {
            $cookies[$name] = $value;
        };

        $user->login(FakeUser::$byId['7'], rememberMe: true);
        self::assertArrayHasKey($user->cookieName, $cookies);
        self::assertNotSame('', $cookies[$user->cookieName]);

        // simulate a NEW session (old session id stolen/invalid) but the browser
        // still sends the identity cookie
        $oldCookieJar = $cookies;
        $_COOKIE[$user->cookieName] = $oldCookieJar[$user->cookieName];

        try {
            $newSession = new ArraySession();
            $restored = new User($newSession, FakeUser::class);
            $restored->cookieSecret = 'test-secret';

            self::assertFalse($restored->isGuest());
            self::assertSame('7', $restored->getId());
            self::assertSame('taro', $restored->getIdentity()?->name);

            // identity now also stored back in the session
            self::assertNotNull($newSession->get(User::SESSION_KEY));
        } finally {
            unset($_COOKIE[$user->cookieName]);
        }
    }

    public function testAutoLoginRejectsTamperedCookie(): void
    {
        $session = new ArraySession();
        $cookies = [];

        $user = $this->makeUser($session);
        $user->cookieSecret = 'test-secret';
        $user->setCookie = function (string $name, string $value, array $options) use (&$cookies): void {
            $cookies[$name] = $value;
        };
        $user->login(FakeUser::$byId['7'], rememberMe: true);

        [$payload] = explode('?', $cookies[$user->cookieName]);
        $tampered = $payload . '?' . str_repeat('0', 64);
        $_COOKIE[$user->cookieName] = $tampered;

        try {
            $brokenSession = new ArraySession();
            $restored = new User($brokenSession, FakeUser::class);
            $restored->cookieSecret = 'test-secret';

            self::assertTrue($restored->isGuest());
            self::assertNull($brokenSession->get(User::SESSION_KEY));
        } finally {
            unset($_COOKIE[$user->cookieName]);
        }
    }

    public function testAutoLoginRejectsWrongAuthKey(): void
    {
        $user = $this->makeUser(new ArraySession());
        $user->cookieSecret = 'test-secret';

        // craft a validly-signed cookie, but auth_key mismatches the identity's
        $payload = '7|other-key';
        $_COOKIE[$user->cookieName] = base64_encode($payload) . '?' . hash_hmac('sha256', $payload, 'test-secret');
        $user->identityClass = FakeUser::class;

        try {
            $freshSession = new ArraySession();
            $restored = new User($freshSession, FakeUser::class);
            $restored->cookieSecret = 'test-secret';

            self::assertTrue($restored->isGuest());
        } finally {
            unset($_COOKIE[$user->cookieName]);
        }
    }

    public function testTokenIdentityForApi(): void
    {
        $user = $this->makeUser(new ArraySession());

        $identity = $user->identityByToken('token-abc');
        self::assertNotNull($identity);
        self::assertSame('7', $identity->getId());
        self::assertNull($user->identityByToken('unknown-token'));
    }
}

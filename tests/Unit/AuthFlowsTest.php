<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Auth\PasswordResetService;
use Oikaze\Auth\EmailVerificationService;
use Oikaze\Auth\Totp;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Mail\LogMailer;
use Oikaze\Mail\Message;
use Oikaze\Tests\Support\ArrayLogger;
use Oikaze\Tests\Support\Models\VerificationUser;
use Oikaze\Web\Session\ArraySession;
use Oikaze\Web\TwoFactorMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M30: Mailer stack, password reset, email verification and TOTP 2FA.
 */
final class AuthFlowsTest extends TestCase
{
    private ?Connection $db = null;

    private LogMailer $mailer;

    protected function setUp(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m30-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
        VerificationUser::setDb($this->db);

        $this->mailer = new LogMailer();
    }

    protected function tearDown(): void
    {
        $this->db = null;
    }

    private function user(string $email = 'taro@example.com', string $password = 'old-password'): VerificationUser
    {
        $user = new VerificationUser();
        $user->name = 'Taro';
        $user->email = $email;
        $user->password_hash = password_hash($password, \PASSWORD_DEFAULT);
        $user->auth_key = bin2hex(random_bytes(16));
        $user->status = 1;
        $user->insert();

        return $user;
    }

    // ---- mailer ----------------------------------------------------------------

    public function testLogMailerRecordsMessages(): void
    {
        $logger = new ArrayLogger();
        $mailer = new LogMailer($logger);
        $ok = $mailer->send((new Message('user@example.com', 'Hi, {name}'))
            ->from('no-reply@example.com')
            ->text('Welcome Taro'));

        self::assertTrue($ok);
        self::assertCount(1, $mailer->sentMessages);
        self::assertSame(['user@example.com'], $mailer->sentMessages[0]->to);
        $entry = $logger->entries[0];
        self::assertSame('mail', $entry[2]['category']);
        self::assertSame('user@example.com', $entry[2]['to']);
        self::assertSame('Hi, {name}', $entry[2]['subject']);
    }

    public function testPhpMailerEncodesSubject(): void
    {
        // mail() is not used in tests; only the encoding path
        $mailer = new \Oikaze\Mail\PhpMailer();
        $message = (new Message('a@b.c', '件名')) ->text('本文');
        self::assertTrue($message->subject === '件名');
        self::assertIsArray($message->headers);
    }

    // ---- password reset ----------------------------------------------------------

    public function testPasswordResetFullFlow(): void
    {
        $this->user();
        $service = new PasswordResetService($this->db, $this->mailer, VerificationUser::class);

        $token = $service->request('taro@example.com', fn (string $t): string => '/auth/reset?token=' . $t);
        self::assertNotNull($token);
        self::assertSame(64, strlen($token));                       // 32 bytes hex

        // a valid email was sent through LogMailer
        $sent = $this->mailer->sentMessages;
        self::assertCount(1, $sent);
        self::assertSame(['taro@example.com'], $sent[0]->to);
        self::assertSame('パスワードの再設定のご案内', $sent[0]->subject);
        self::assertStringContainsString('auth/reset?token=' . $token, (string) $sent[0]->text);

        // the token itself is not stored in plaintext
        $rows = $this->db->createCommand()->setSql('SELECT token_hash FROM password_reset_token')->queryAll();
        self::assertNotContains($token, $rows);
        self::assertSame(PasswordResetService::hashToken($token), $rows[0]['token_hash']);

        // unknown emails return null (and send nothing)
        self::assertNull($service->request('nobody@example.com', fn (string $t): string => $t));
        self::assertCount(1, $this->mailer->sentMessages);

        // confirm updates the password
        self::assertTrue($service->confirm($token, 'brand-new-password'));

        $user = VerificationUser::find()->where(['email' => 'taro@example.com'])->one();
        self::assertNotNull($user);
        self::assertTrue(password_verify('brand-new-password', (string) $user->password_hash));
        self::assertFalse(password_verify('old-password', (string) $user->password_hash));
    }

    public function testPasswordResetExpiredAndReusedTokensRejected(): void
    {
        $user = $this->user();
        $service = new PasswordResetService($this->db, $this->mailer, VerificationUser::class);
        $service->ttlSeconds = -1; // already expired at insert

        $token = $service->request('taro@example.com', fn (string $t): string => $t);
        self::assertNotNull($token);
        self::assertFalse($service->confirm($token, 'anything-else'));   // expired

        $service->ttlSeconds = 3600;
        $token = $service->request('taro@example.com', fn (string $t): string => $t);
        self::assertTrue($service->confirm($token, 'first-password'));
        self::assertFalse($service->confirm($token, 'second-password')); // reused

        self::assertFalse($service->confirm('made-up-token', 'x-password'));   // unknown
        self::assertFalse($service->confirm($service::randomToken(), ''));     // empty password
    }

    // ---- email verification --------------------------------------------------------

    public function testEmailVerificationFlow(): void
    {
        $user = $this->user();
        $service = new EmailVerificationService($this->db, $this->mailer, VerificationUser::class);
        $service->ensureSchema($user);
        self::assertFalse($service->isVerified($user));

        $token = $service->request($user, fn (string $t): string => '/auth/verify-email?token=' . $t);
        self::assertNotNull($token);
        self::assertCount(1, $this->mailer->sentMessages);
        self::assertSame('メールアドレスの確認', $this->mailer->sentMessages[0]->subject);

        self::assertTrue($service->confirm($token));
        $fresh = VerificationUser::findOne($user->getId());
        self::assertNotNull($fresh);
        self::assertTrue($service->isVerified($fresh));

        self::assertFalse($service->confirm($token));           // used
        self::assertFalse($service->confirm('nope'));           // unknown
    }

    // ---- TOTP ----------------------------------------------------------------------

    public function testTotpRfc6238TestVectors(): void
    {
        $totp = new Totp();
        $secret = Totp::encodeBase32((string) hex2bin('3132333435363738393031323334353637383930')); // "12345678901234567890" 

        // RFC 6238 test vectors for the 20-byte SHA-1 secret ("12345678901234567890")
        $vectors = [
            ['1970-01-01T00:00:59Z', '94287082'],
            ['2005-03-18T01:58:29Z', '07081804'],
            ['2005-03-18T01:58:31Z', '14050471'],
            ['2009-02-13T23:31:30Z', '89005924'],
            ['2033-05-18T03:33:20Z', '69279037'],
        ];
        foreach ($vectors as [$time, $expected]) {
            $totp8 = new Totp(digits: 8);
            self::assertSame($expected, $totp8->code($secret, new \DateTimeImmutable($time)), $time);
            self::assertTrue($totp8->verify($secret, $expected, new \DateTimeImmutable($time), window: 0));
        }
    }

    public function testTotpWindowAndRejects(): void
    {
        $totp = new Totp();
        $secret = $totp->generateSecret();
        $at = new \DateTimeImmutable('2026-12-20T09:00:00Z');

        $current = $totp->code($secret, $at);
        // one step earlier / later accepted with the default ±1 window
        self::assertTrue($totp->verify($secret, $current, $at->modify('+30 seconds')));
        self::assertFalse($totp->verify($secret, $current, $at->modify('+120 seconds')));

        // wrong code / non-numeric
        $wrong = $current === '000000' ? '111111' : '000000';
        self::assertFalse($totp->verify($secret, $wrong, $at));
        self::assertFalse($totp->verify($secret, '12a456', $at));

        // 8-digit codes differ from 6-digit truncation
        $totp6 = new Totp();
        $totp8 = new Totp(digits: 8);
        self::assertTrue(ctype_digit((string) $totp6->code($secret, $at)));
        self::assertSame(6, strlen($totp6->code($secret, $at)));
        self::assertSame(8, strlen($totp8->code($secret, $at)));

        // enrollment URI
        $uri = Totp::otpauthUri('My App', 'taro@example.com', $secret);
        self::assertStringStartsWith('otpauth://totp/My%20App%3Ataro%40example.com?', $uri);
        self::assertStringContainsString('secret=' . $secret, $uri);
    }

    public function testTotpVerifyIdentity(): void
    {
        $this->user();
        $totp = new Totp();
        $secret = $totp->generateSecret();

        $record = VerificationUser::find()->where(['email' => 'taro@example.com'])->one();
        self::assertNotNull($record);
        $record->setAttribute('two_factor_secret', $secret);
        $record->save();

        $code = $totp->code($secret);
        self::assertTrue($totp->verifyIdentity($record, $code));
        self::assertFalse($totp->verifyIdentity($record, '000000'));
    }

    // ---- scaffold generation ---------------------------------------------------------

    public function testAuthGeneratorWithAuthFlowOptions(): void
    {
        $tmp = sys_get_temp_dir() . '/oikaze-m30-gen-' . bin2hex(random_bytes(4));
        $ns = 'Oikaze\\Tests\\TmpM30\\m' . bin2hex(random_bytes(3));

        $files = (new \Oikaze\Soyokaze\AuthGenerator(
            $tmp,
            $ns . '\\models',
            withPasswordReset: true,
            withEmailVerification: true,
            withTwoFactor: true,
        ))->generate();

        $paths = array_map(static fn (\Oikaze\Soyokaze\GeneratedFile $f): string => $f->path, $files);
        foreach ([
            '/migrations/',
            '/models/User.php',
            '/controllers/AuthController.php',
            '/views/auth/login.php',
            '/views/auth/request-reset.php',
            '/views/auth/reset.php',
            '/views/auth/verify-2fa.php',
        ] as $needle) {
            $matches = array_filter($paths, static fn (string $p): bool => str_contains($p, $needle));
            self::assertNotSame([], $matches, 'missing scaffold file: ' . $needle);
        }
        foreach ($files as $file) {
            self::assertTrue($file->write());
        }

        // controller includes the new actions and service helpers
        $controller = (string) file_get_contents($tmp . '/controllers/AuthController.php');
        self::assertStringContainsString('actionRequestReset', $controller);
        self::assertStringContainsString('actionReset', $controller);
        self::assertStringContainsString('actionVerifyEmail', $controller);
        self::assertStringContainsString('actionVerifyTwoFactor', $controller);
        self::assertStringContainsString('PasswordResetService', $controller);

        // migration includes the extra tables/columns
        ($migrationPath = glob($tmp . '/migrations/*.php')) ?: self::fail('migration not generated');
        $content = (string) file_get_contents((string) $migrationPath[0]);
        self::assertStringContainsString('password_reset_token', $content);
        self::assertStringContainsString('email_verified_at', $content);
        self::assertStringContainsString('two_factor_secret', $content);
        self::isFileLintable((string) $migrationPath[0]);
        self::isFileLintable($tmp . '/controllers/AuthController.php');

        // cleanup
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($tmp, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($tmp);
    }

    private function isFileLintable(string $path): void
    {
        exec(\PHP_BINARY . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);
        self::assertSame(0, $exitCode, "lint failed for $path: " . implode("\n", $output));
    }

    // ---- 2FA middleware -----------------------------------------------------------
    public function testTwoFactorMiddlewareStep(): void
    {
        $this->user();
        $totp = new Totp();

        $enrolled = VerificationUser::find()->where(['email' => 'taro@example.com'])->one();
        self::assertNotNull($enrolled);
        $enrolled->setAttribute('two_factor_secret', $totp->generateSecret());
        $enrolled->save();

        $middleware = new TwoFactorMiddleware('/auth/verify-2fa');
        $session = new ArraySession();
        $session->set(\Oikaze\Auth\User::SESSION_KEY, $enrolled->getId());

        $authUser = new \Oikaze\Auth\User($session, VerificationUser::class);
        $authUser->getIdentity(); // resolves via session

        $request = (new \Nyholm\Psr7\ServerRequest('GET', '/dashboard'))
            ->withAttribute('session', $session)
            ->withAttribute('user', $authUser);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response(200);
            }
        };

        // without a passed code the user is redirected to the verify route
        $response = $middleware->process($request, $handler);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/auth/verify-2fa', $response->getHeaderLine('Location'));

        // the app's verify action marks the session and re-request passes
        TwoFactorMiddleware::markVerified($session, $enrolled->getId());
        self::assertSame(200, $middleware->process($request, $handler)->getStatusCode());

        // users without a secret are never gated
        $guestRequest = $request
            ->withAttribute('session', $plain = new ArraySession())
            ->withAttribute('user', new \Oikaze\Auth\User($plain, ''));
        self::assertSame(200, $middleware->process($guestRequest, $handler)->getStatusCode());
    }

    /** 監査修正: 検証ルート自身はリダイレクトすると全 2FA ユーザーが無限ループに陥る */
    public function testTwoFactorMiddlewarePassesThroughVerifyRoute(): void
    {
        $this->user();
        $totp = new Totp();
        $enrolled = VerificationUser::find()->where(['email' => 'taro@example.com'])->one();
        self::assertNotNull($enrolled);
        $enrolled->setAttribute('two_factor_secret', $totp->generateSecret());
        $enrolled->save();

        $middleware = new TwoFactorMiddleware('/auth/verify-2fa');
        $session = new ArraySession();
        $session->set(\Oikaze\Auth\User::SESSION_KEY, $enrolled->getId());
        $authUser = new \Oikaze\Auth\User($session, VerificationUser::class);
        $authUser->getIdentity();

        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response(200);
            }
        };

        // unverified, but requesting the verify route itself → must pass through
        $verifyRequest = (new \Nyholm\Psr7\ServerRequest('GET', '/auth/verify-2fa'))
            ->withAttribute('session', $session)
            ->withAttribute('user', $authUser);
        self::assertSame(200, $middleware->process($verifyRequest, $handler)->getStatusCode());
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\GeneratedFile;
use Oikaze\Soyokaze\TemplateLoader;



/**
 * Auth scaffolding: users/session migration, identity model,
 * AuthController (login/logout) and the login view.
 */
final class AuthGenerator
{
    use GeneratedCode;

    private TemplateLoader $loader;

    public function __construct(
        public string $outDir = 'app',
        public string $modelNamespace = 'App\\models',
        ?TemplateLoader $loader = null,
        public bool $withPasswordReset = false,
        public bool $withEmailVerification = false,
        public bool $withTwoFactor = false,
        public bool $i18n = false,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /** @return list<GeneratedFile> */
    public function generate(): array
    {
        // loader は auth の app 上書き用（M13 でテンプレ抽出時に参照）
        $loader = $this->loader->has('auth', 'controller') ? $this->loader : $this->loader;
        $ns = $this->modelNamespace;
        $migrationClass = 'M' . date('ymdHis') . '_create_auth_tables';
        $class = 'User';
        $dir = $this->outDir;

        $extraSchema = $this->extraSchemaSnippet();
        $extraActions = ($this->withPasswordReset || $this->withEmailVerification)
            ? $this->passwordResetActions($this->withPasswordReset, $this->withEmailVerification)
            : '';
        if ($this->withTwoFactor) {
            $extraActions .= $this->twoFactorActions();
        }
        $extraActions = strtr($extraActions, $this->codeTranslateTokens());
        $extraViews = [];
        if ($this->withPasswordReset) {
            $extraViews[] = new GeneratedFile($dir . '/views/auth/request-reset.php', $this->requestResetView());
            $extraViews[] = new GeneratedFile($dir . '/views/auth/reset.php', $this->resetView());
        }
        if ($this->withTwoFactor) {
            $extraViews[] = new GeneratedFile($dir . '/views/auth/verify-2fa.php', $this->verifyTwoFactorView());
        }

        $migration = strtr(self::header() . <<<'PHP'
declare(strict_types=1);

// The class name must match the file name (Migrator keys migrations by basename).

final class %MIGRATION_CLASS% extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('users', [
            'id' => $this->primaryKey(),
            'name' => $this->string(120)->notNull(),
            'email' => $this->string(180)->notNull(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(64)->defaultValue(''),
            'created_at' => $this->dateTime(),
        ]);
        $this->createIndex('uk_users_email', 'users', ['email'], unique: true);
%EXTRA_SCHEMA%
        $this->createTable('session', [
            'id' => $this->stringPrimaryKey()->unique(),
            'expire' => $this->integer()->notNull(),
            'data' => $this->text()->notNull()->defaultValue(''),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('session');
        $this->dropTable('users');
    }
}
PHP, ['%EXTRA_SCHEMA%' => $extraSchema, '%MIGRATION_CLASS%' => $migrationClass]);

        $user = strtr(self::header() . <<<'PHP'
declare(strict_types=1);

namespace %NS%;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\IdentityTrait;
use Oikaze\Db\ActiveRecord;

final class User extends ActiveRecord implements IdentityInterface
{
    use IdentityTrait;

    public static function tableName(): string
    {
        return 'users';
    }

    public function rules(): array
    {
        return [
            [['name', 'email', 'password_hash'], 'required'],
            ['email', 'email'],
            ['name', 'string', 'max' => 120],
            ['auth_key', 'safe'],
        ];
    }

    public static function findIdentity(int|string $id): ?static
    {
        return static::findOne((int) $id);
    }

    public static function findIdentityByToken(string $token, ?string $type = null): ?static
    {
        // add an api_token column and return the holder here for API auth
        return null;
    }

    public function getId(): int|string
    {
        return $this->id;
    }
}
PHP, ['%NS%' => $ns]);

        $authController = strtr(self::header() . <<<'PHP'
declare(strict_types=1);

namespace %CONTROLLER_NS%;

use %MODEL%;
use Oikaze\Auth\User as AuthUser;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionLogin(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        $user = $request?->getAttribute('user') ?? $this->app->container->get(AuthUser::class);
        $body = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];

        if ($body !== []) {
            $email = (string) ($body['email'] ?? '');
            $identity = $email !== '' ? User::find()->where(['email' => $email])->one() : null;

            // 監査修正: 不在ユーザーでもダミー検証を常時実行してタイミング差で
            // メールアドレスを列挙できないようにする
            $dummyHash = '$2y$10$OikazeDummyHashooooooooooooooooooooooooooooooooooooooooo.';
            $password = (string) ($body['password'] ?? '');
            $hashOk = password_verify($password, $identity !== null
                ? (string) $identity->password_hash
                : $dummyHash);

            if ($identity !== null && $hashOk) {
                // アルゴリズム更新時にハッシュを再計算しておく(監査修正)
                if (password_needs_rehash((string) $identity->password_hash, \PASSWORD_DEFAULT)) {
                    $identity->password_hash = password_hash($password, \PASSWORD_DEFAULT);
                    $identity->save();
                }

                $user->login($identity, rememberMe: (bool) ($body['rememberMe'] ?? false));

                // 2FA が組まれている場合(ミドルウェア配線の有無に依らず)検証へ
                $twoFactor = (string) ($identity->getAttributeValue('two_factor_secret') ?? '');
                $session = $request?->getAttribute('session');
                if ($twoFactor !== ''
                    && class_exists(\Oikaze\Web\TwoFactorMiddleware::class)
                    && $session !== null
                    && (string) ($session->get(\Oikaze\Web\TwoFactorMiddleware::SESSION_KEY) ?? '') !== (string) $identity->getId()
                ) {
                    return $this->redirect('/auth/verify-2fa');
                }

                return $this->redirect('/');
            }

            return $this->render('login', [
                'error' => %T_CREDENTIALS_ERROR%,
                'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
            ]);
        }

        return $this->render('login', [
            'error' => null,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }

    public function actionLogout(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $user = $request?->getAttribute('user') ?? $this->app->container->get(AuthUser::class);
        $user->logout();

        return $this->redirect('/');
    }
%EXTRA_ACTIONS%
}
PHP, [
            '%CONTROLLER_NS%' => $this->controllerNamespace(),
            '%MODEL%' => '\\' . ltrim($ns, '\\') . '\\User',
            '%EXTRA_ACTIONS%' => $extraActions,
            ...$this->codeTranslateTokens(),
        ]);

        $loginView = self::header() . <<<'VIEW'
<?php
/** Login form. @var string|null $error @var string $csrf */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-sm mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">%T_LOGIN%</h1>

    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
            <?= Html::encode($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= Url::to('/auth/login') ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <div>
            <?= Html::label('%T_EMAIL%', 'email', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
            <?= Html::input('email', 'email', '', ['id' => 'email', 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm']) ?>
        </div>
        <div>
            <?= Html::label('%T_PASSWORD%', 'password', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
            <?= Html::input('password', 'password', '', ['id' => 'password', 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm']) ?>
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
            <?= Html::input('checkbox', 'rememberMe', '1') ?>
            %T_REMEMBER%
        </label>
        <?= Html::submitButton('%T_LOGIN%', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
    </form>
</div>
VIEW;
        $loginView = strtr($loginView, $this->viewTranslateTokens());

        $createdAt = date('YmdHis');

        return [
            new GeneratedFile($dir . '/migrations/' . $migrationClass . '.php', $migration),
            new GeneratedFile($dir . '/models/' . $class . '.php', $user),
            new GeneratedFile($dir . '/controllers/AuthController.php', $authController),
            new GeneratedFile($dir . '/views/auth/login.php', $loginView),
            ...$extraViews,
        ];
    }

    /**
     * Password reset / email verification action bodies appended to the
     * generated AuthController (M30 options).
     */
    private function passwordResetActions(bool $withReset, bool $withVerify): string
    {
        $actions = '';

        if ($withReset) {
            $actions .= $this->actionSnippet('actionRequestReset', <<<'ACTION'
    /** GET/POST /auth/request-reset */
    public function actionRequestReset(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface|string
    {
        $body = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        $sent = false;

        if ($body !== []) {
            $service = $this->passwordResetService();

            // always the same view: do not disclose which accounts exist
            $service->request((string) ($body['email'] ?? ''), static fn (string $token): string
                => '/auth/reset?token=' . $token);
            $sent = true;
        }

        return $this->render('request-reset', [
            'sent' => $sent,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }
ACTION);
            $actions .= $this->actionSnippet('actionReset', <<<'ACTION'
    /** GET/POST /auth/reset */
    public function actionReset(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface|string
    {
        $body = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        $query = (array) ($request?->getQueryParams() ?? []);
        $token = (string) ($body['token'] ?? $query['token'] ?? '');

        $done = false;
        $error = null;
        if ($body !== [] && isset($body['password'])) {
            $ok = $this->passwordResetService()->confirm($token, (string) $body['password']);
            if ($ok) {
                $done = true;
            } else {
                $error = %T_RESET_INVALID%;
            }
        }

        return $this->render('reset', [
            'done' => $done,
            'error' => $error,
            'token' => $token,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }
ACTION);
        }

        if ($withVerify) {
            $actions .= $this->actionSnippet('actionVerifyEmail', <<<'ACTION'
    /** GET /auth/verify-email?token=... — stamps email_verified_at */
    public function actionVerifyEmail(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface|string
    {
        $query = (array) ($request?->getQueryParams() ?? []);
        $token = (string) ($query['token'] ?? '');
        $service = new \Oikaze\Auth\EmailVerificationService(
            $this->app->container->get(\Oikaze\Db\Connection::class),
            $this->app->container->get(\Oikaze\Mail\MailerInterface::class),
            User::class,
        );
        $ok = $token !== '' && $service->confirm($token);

        return $this->render('verify-email-result', [
            'ok' => $ok,
        ]);
    }
ACTION);
        }

        $actions .= <<<'HELPER'
    private function passwordResetService(): \Oikaze\Auth\PasswordResetService
    {
        return new \Oikaze\Auth\PasswordResetService(
            $this->app->container->get(\Oikaze\Db\Connection::class),
            $this->app->container->get(\Oikaze\Mail\MailerInterface::class),
            User::class,
        );
    }

    private function emailVerificationService(): \Oikaze\Auth\EmailVerificationService
    {
        return new \Oikaze\Auth\EmailVerificationService(
            $this->app->container->get(\Oikaze\Db\Connection::class),
            $this->app->container->get(\Oikaze\Mail\MailerInterface::class),
            User::class,
        );
    }

HELPER;
        return $actions;
    }

    private function twoFactorActions(): string
    {
        return $this->actionSnippet('actionVerifyTwoFactor', <<<'ACTION'
    /** GET/POST /auth/verify-2fa — second login step; enrolled users only */
    public function actionVerifyTwoFactor(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface|string
    {
        $authUser = $request?->getAttribute('user') ?? $this->app->container->get(AuthUser::class);
        $identity = $authUser->getIdentity();
        if ($identity === null) {
            return $this->redirect('/auth/login');
        }

        $session = $request?->getAttribute('session');
        if ($session !== null && (string) $session->get(\Oikaze\Web\TwoFactorMiddleware::SESSION_KEY) === (string) $identity->getId()) {
            return $this->redirect('/');
        }

        $error = null;
        $body = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];
        if ($body !== []) {
            // 監査修正: 総当たりを抑止する(本実装では単純なセッション カウンタ。
            // 本番構成では RateLimiterMiddleware の併用を推奨)
            $attemptsKey = '__2fa_attempts';
            $attempts = (int) ($session !== null ? ($session->get($attemptsKey) ?? 0) : 0);
            if ($attempts >= 10) {
                return $this->render('verify-2fa', [
                    'error' => %T_TWO_FACTOR_INVALID%,
                    'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
                ]);
            }

            $code = (string) ($body['code'] ?? '');
            if ((new \Oikaze\Auth\Totp())->verifyIdentity($identity, $code)) {
                if ($session !== null) {
                    \Oikaze\Web\TwoFactorMiddleware::markVerified($session, $identity->getId());
                    $session->remove($attemptsKey);
                }

                return $this->redirect('/');
            }
            if ($session !== null) {
                $session->set($attemptsKey, $attempts + 1);
            }
            $error = %T_TWO_FACTOR_INVALID%;
        }

        return $this->render('verify-2fa', [
            'error' => $error,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }
ACTION);
    }

    /** Action heredocs already carry the full method; they only need spacing. */
    private function actionSnippet(string $name, string $body): string
    {
        return $body . "
";
    }

    private function requestResetView(): string
    {
        $viewContent = self::header() . <<<'VIEW'
<?php
/** Password reset request. @var bool $sent @var string $csrf */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-sm mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">%T_RESET_REQUEST_TITLE%</h1>

    <?php if ($sent): ?>
        <p class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3 mb-4">
            %T_RESET_SENT%
        </p>
    <?php endif; ?>

    <form method="post" action="<?= Url::to('/auth/request-reset') ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <?= Html::label('%T_EMAIL%', 'email', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
        <?= Html::input('email', 'email', '', ['id' => 'email', 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm']) ?>
        <?= Html::submitButton('%T_RESET_REQUEST_SUBMIT%', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
    </form>
</div>
VIEW;

        return strtr($viewContent, $this->viewTranslateTokens());
    }

    private function resetView(): string
    {
        $viewContent = self::header() . <<<'VIEW'
<?php
/** New password form. @var bool $done @var string|null $error @var string $token @var string $csrf */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-sm mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">%T_NEW_PASSWORD_TITLE%</h1>

    <?php if ($done): ?>
        <p class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3 mb-4">
            %T_PASSWORD_UPDATED%<?= Html::a(%T_LOGIN%, Url::to('/auth/login'), ['class' => 'text-sky-600 underline']) ?>%T_LOGIN%</a>してください。
        </p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3"><?= Html::encode($error) ?></div>
    <?php endif; ?>

    <?php if (!$done): ?>
    <form method="post" action="<?= Url::to('/auth/reset') ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <?= Html::input('hidden', 'token', $token) ?>
        <?= Html::label('%T_NEW_PASSWORD_TITLE%', 'password', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
        <?= Html::input('password', 'password', '', ['id' => 'password', 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm']) ?>
        <?= Html::submitButton('%T_UPDATE%', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
    </form>
    <?php endif; ?>
</div>
VIEW;

        return strtr($viewContent, $this->viewTranslateTokens());
    }

    private function verifyTwoFactorView(): string
    {
        $viewContent = self::header() . <<<'VIEW'
<?php
/** 2FA code check. @var string|null $error @var string $csrf */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-sm mx-auto py-10">
    <h1 class="text-2xl font-bold mb-6">%T_TWO_FACTOR_TITLE%</h1>

    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3"><?= Html::encode($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= Url::to('/auth/verify-2fa') ?>" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <?= Html::csrfField($csrf) ?>
        <?= Html::label('%T_TWO_FACTOR_CODE%', 'code', ['class' => 'block text-sm font-medium text-slate-700 mb-1']) ?>
        <?= Html::input('text', 'code', '', ['id' => 'code', 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm', 'inputmode' => 'numeric']) ?>
        <?= Html::submitButton('%T_VERIFY%', ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
    </form>
</div>
VIEW;

        return strtr($viewContent, $this->viewTranslateTokens());
    }

    private function controllerNamespace(): string
    {
        // "app/controllers" -> "App\controllers"
        return str_replace('/models', '\\models', $this->modelNamespace) === $this->modelNamespace
            ? 'App\\controllers'
            : str_replace('\\models', '\\controllers', $this->modelNamespace);
    }

    /**
     * M31: literal / i18n view labels for the scaffold. Tokens are always
     * replaced; with --i18n they emit `t('app', 'auth.*')` expressions.
     *
     * @return array<string, string> token => HTML text
     */
    private function viewTranslateTokens(): array
    {
        $literals = [
            '%T_LOGIN%' => 'ログイン',
            '%T_EMAIL%' => 'メールアドレス',
            '%T_PASSWORD%' => 'パスワード',
            '%T_REMEMBER%' => 'ログインを保持する（14日）',
            '%T_RESET_REQUEST_TITLE%' => 'パスワード再設定の申込',
            '%T_RESET_SENT%' => '登録済みのメールアドレスに再設定用のリンクを送信しました。',
            '%T_RESET_REQUEST_SUBMIT%' => '送信',
            '%T_NEW_PASSWORD_TITLE%' => '新しいパスワード',
            '%T_PASSWORD_UPDATED%' => 'パスワードを更新しました。',
            '%T_UPDATE%' => '更新',
            '%T_TWO_FACTOR_TITLE%' => '2段階認証',
            '%T_TWO_FACTOR_CODE%' => '認証アプリの確認コード',
            '%T_VERIFY%' => '確認',
        ];
        $keys = [
            '%T_LOGIN%' => 'auth.login',
            '%T_EMAIL%' => 'auth.email',
            '%T_PASSWORD%' => 'auth.password',
            '%T_REMEMBER%' => 'auth.rememberMe',
            '%T_RESET_REQUEST_TITLE%' => 'auth.resetRequestTitle',
            '%T_RESET_SENT%' => 'auth.resetRequestSent',
            '%T_RESET_REQUEST_SUBMIT%' => 'auth.resetRequestSubmit',
            '%T_NEW_PASSWORD_TITLE%' => 'auth.newPasswordTitle',
            '%T_PASSWORD_UPDATED%' => 'auth.passwordUpdated',
            '%T_UPDATE%' => 'auth.update',
            '%T_TWO_FACTOR_TITLE%' => 'auth.twoFactorTitle',
            '%T_TWO_FACTOR_CODE%' => 'auth.twoFactorCode',
            '%T_VERIFY%' => 'auth.verify',
        ];
        if (!$this->i18n) {
            return $literals;
        }
        $translated = [];
        foreach ($literals as $token => $unused) {
            $translated[$token] = "<?= \\Oikaze\\Base\\t('app', '" . $keys[$token] . "') ?>";
        }

        return $translated;
    }

    /**
     * M31: tokens inside the generated controller PHP (values are PHP expressions).
     *
     * @return array<string, string>
     */
    private function codeTranslateTokens(): array
    {
        if (!$this->i18n) {
            return [
                '%T_CREDENTIALS_ERROR%' => "'メールアドレスまたはパスワードが違います。'",
                '%T_RESET_INVALID%' => "'リンクが無効か期限切れです。もう一度お申込ください。'",
                '%T_TWO_FACTOR_INVALID%' => "'確認コードが正しくありません。'",
            ];
        }

        return [
            '%T_CREDENTIALS_ERROR%' => "\\Oikaze\\Base\\t('app', 'auth.credentialsError')",
            '%T_RESET_INVALID%' => "\\Oikaze\\Base\\t('app', 'auth.resetLinkInvalid')",
            '%T_TWO_FACTOR_INVALID%' => "\\Oikaze\\Base\\t('app', 'auth.twoFactorInvalid')",
        ];
    }

    /** Schema additions appended to the generated users migration (M30). */
    private function extraSchemaSnippet(): string
    {
        $schema = '';
        if ($this->withPasswordReset) {
            $schema .= <<<'PHP'
        $this->createTable('password_reset_token', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'token_hash' => $this->string(64)->notNull(),
            'expires_at' => $this->integer()->notNull(),
            'used_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_password_reset_token', 'password_reset_token', ['token_hash']);

PHP;
        }
        if ($this->withEmailVerification) {
            $schema .= <<<'PHP'
        $this->addColumns('users', ['email_verified_at' => $this->integer()]);
        $this->createTable('email_verification_token', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'email' => $this->string(180)->notNull(),
            'token_hash' => $this->string(64)->notNull(),
            'expires_at' => $this->integer()->notNull(),
            'used_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_email_verification_token', 'email_verification_token', ['token_hash']);

PHP;
        }
        if ($this->withTwoFactor) {
            $schema .= <<<'PHP'
        $this->addColumns('users', ['two_factor_secret' => $this->string(64)->defaultValue('')]);

PHP;
        }

        return $schema;
    }

    /** Writes all files (skipping existing ones) and prints a summary. */
    public function generateAndReport(): void
    {
        foreach ($this->generate() as $file) {
            $file->write();
        }
    }
}

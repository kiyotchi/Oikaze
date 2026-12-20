<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\FormModel;
use Oikaze\Base\I18N;
use Oikaze\Console\Application as ConsoleApplication;
use Oikaze\Console\CacheFlushCommand;
use Oikaze\Support\Env;
use Oikaze\Web\Application;
use Oikaze\Web\ErrorHandler;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M15: message i18n — validator messages, HTTP error pages, CLI output and
 * application name switching via `.env OIKAZE_LANG` / `OIKAZE_APP_NAME` and
 * app-side catalog overrides.
 */
final class I18nTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        I18N::reset();
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-i18n-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        I18N::reset();
        Env::reset();
        \putenv('OIKAZE_LANG');
        \putenv('OIKAZE_APP_NAME');
        unset(
            $_ENV['OIKAZE_LANG'], $_SERVER['OIKAZE_LANG'],
            $_ENV['OIKAZE_APP_NAME'], $_SERVER['OIKAZE_APP_NAME'],
        );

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

    private function form(?string $customRequiredMessage = null): FormModel
    {
        $message = $customRequiredMessage;

        return new class ($message) extends FormModel {
            public string $name = '';
            public string $email = 'not-an-email';
            public int $age = 3;
            public string $code = 'abcdef';

            public function __construct(private readonly ?string $customRequiredMessage)
            {
            }

            public function rules(): array
            {
                $required = [['name', 'email'], 'required'];
                if ($this->customRequiredMessage !== null) {
                    $required['message'] = $this->customRequiredMessage;
                }

                return [
                    $required,
                    ['email', 'email'],
                    ['age', 'integer', 'min' => 10],
                    ['code', 'string', 'max' => 3],
                ];
            }

            public function attributeLabels(): array
            {
                return ['name' => 'Name', 'email' => 'Email', 'age' => 'Age', 'code' => 'Code'];
            }
        };
    }

    public function testValidatorMessagesDefaultToJapanese(): void
    {
        $form = $this->form();
        self::assertFalse($form->validate());
        $errors = $form->getFirstErrors();

        self::assertSame('Name は入力必須です。', $errors['name']);
        self::assertSame('Email は有効なメールアドレスを入力してください。', $errors['email']);
        self::assertSame('Age は 10 以上で入力してください。', $errors['age']);
        self::assertSame('Code は 3 文字以内で入力してください。', $errors['code']);
    }

    public function testValidatorMessagesSwitchToEnglish(): void
    {
        I18N::setLocale('en');

        $form = $this->form();
        self::assertFalse($form->validate());
        $errors = $form->getFirstErrors();

        self::assertSame('Name is required.', $errors['name']);
        self::assertSame('Email is not a valid email address.', $errors['email']);
        self::assertSame('Age must be no less than 10.', $errors['age']);
        self::assertSame('Code should contain at most 3 characters.', $errors['code']);
    }

    public function testCustomValidatorMessageIsNotTranslated(): void
    {
        I18N::setLocale('en');

        $form = $this->form('CUSTOM: {attribute}');
        $form->validate();
        $errors = $form->getFirstErrors();

        self::assertSame('CUSTOM: Name', $errors['name']);
        self::assertSame('Email is not a valid email address.', $errors['email']);
    }

    public function testUndefinedLocaleFallsBackToEnglish(): void
    {
        I18N::setLocale('xx');

        self::assertSame(
            '{attribute} is required.',
            I18N::translate('validator', 'required'),
        );
    }

    public function testAppCatalogOverridesFrameworkCatalog(): void
    {
        file_put_contents($this->tmpDir . '/ja.php', <<<'PHP'
<?php
return [
    'app' => ['app.name' => 'マイアプリ', 'crud.index' => '一覧表'],
    'validator' => ['required' => '{attribute} は必須（カスタム）'],
];
PHP);
        I18N::reset();
        I18N::$appMessagesDir = $this->tmpDir;

        self::assertSame('マイアプリ', I18N::appName());
        self::assertSame('一覧表', I18N::translate('app', 'crud.index'));
        self::assertSame('Name は必須（カスタム）', I18N::translate('validator', 'required', ['attribute' => 'Name']));
        // 未上書きのキーは framework 既定のまま（en フォールバック含む）
        self::assertSame('Name is required.', I18N::translate('validator', 'required', ['attribute' => 'Name'], 'en'));
    }

    public function testAppNameResolutionOrder(): void
    {
        self::assertSame('Oikaze', I18N::appName());

        file_put_contents($this->tmpDir . '/ja.php', "<?php return ['app' => ['app.name' => 'カタログ名']];");
        I18N::reset();
        I18N::$appMessagesDir = $this->tmpDir;
        self::assertSame('カタログ名', I18N::appName());

        \putenv('OIKAZE_APP_NAME=EnvApp');
        self::assertSame('EnvApp', I18N::appName());
    }

    public function testDotEnvSetsLocaleAndAppNameThroughApplication(): void
    {
        $dotenv = $this->tmpDir . '/.env';
        file_put_contents($dotenv, "OIKAZE_LANG=en\nOIKAZE_APP_NAME=EnvApp\n");

        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => $dotenv,
                'debug' => false,
            ],
        );

        self::assertSame('en', I18N::locale());
        self::assertSame('EnvApp', I18N::appName());

        $response = $app->handle(RequestFactory::create('GET', '/no/such/route', ['Accept' => 'text/html']));
        $body = (string) $response->getBody();
        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('Not Found', $body);
        self::assertStringContainsString('— EnvApp', $body);

        // en → ja 切替で HTTP エラー文言も切り替わる
        I18N::setLocale('ja');
        $response2 = $app->handle(RequestFactory::create('GET', '/no/such/route', ['Accept' => 'text/html']));
        $body2 = (string) $response2->getBody();
        self::assertStringContainsString('ページが見つかりません', $body2);
        self::assertStringNotContainsString('Not Found', $body2);
    }

    public function testErrorHandlerProblemDetailsTitleIsLocalized(): void
    {
        $request = RequestFactory::create('GET', '/api/x', ['Accept' => 'application/json']);
        $handler = new ErrorHandler(debug: false);

        $ja = json_decode((string) $handler->render(new \RuntimeException('boom'), $request)->getBody(), true);
        self::assertSame('500 サーバーエラーが発生しました', $ja['title']);

        I18N::setLocale('en');
        $en = json_decode((string) $handler->render(new \RuntimeException('boom'), $request)->getBody(), true);
        self::assertSame('500 Internal Server Error', $en['title']);
    }

    public function testCliMessagesSwitchWithLocaleAndShowAppName(): void
    {
        $missing = $this->tmpDir . '/nonexistent-cache';
        $console = new ConsoleApplication(
            ['cache/flush' => CacheFlushCommand::class],
            envPath: null,
        );

        I18N::setLocale('ja');
        ob_start();
        $console->run(['oikaze', 'cache/flush', '--path=' . $missing]);
        $outJa = (string) ob_get_clean();
        self::assertStringContainsString('削除対象がありません', $outJa);

        I18N::setLocale('en');
        ob_start();
        $console->run(['oikaze', 'cache/flush', '--path=' . $missing]);
        $outEn = (string) ob_get_clean();
        self::assertStringContainsString('Nothing to flush', $outEn);

        \putenv('OIKAZE_APP_NAME=MyApp');
        I18N::setLocale('en');
        ob_start();
        $console->run(['oikaze', 'list']);
        $listEn = (string) ob_get_clean();
        self::assertStringContainsString('MyApp Console', $listEn);

        I18N::setLocale('ja');
        ob_start();
        $console->run(['oikaze', 'list']);
        $listJa = (string) ob_get_clean();
        self::assertStringContainsString('MyApp コンソール', $listJa);
    }
}

<?php

declare(strict_types=1);

// Oikaze example application entry point.
// App-level settings live in .env (loaded below) — no config/ folder.

require __DIR__ . '/../vendor/autoload.php';

use Example\models\Message;
use Example\models\User;
use Oikaze\Ai\AiComponent as AiComponentClass;
use Oikaze\Assets\AssetManager;
use Oikaze\Auth\User as AuthUser;
use Oikaze\Db\Connection;
use Oikaze\Support\Env;
use Oikaze\Web\Application;
use Oikaze\Web\AssetsMiddleware;
use Oikaze\Web\CsrfMiddleware;
use Oikaze\Web\Session\DbSession;
use Oikaze\Web\Session\Session;
use Oikaze\Web\SessionMiddleware;

Env::load(__DIR__ . '/.env');

$db = new Connection([
    'dsn' => Env::get('OIKAZE_DB_DSN') ?? 'sqlite:' . __DIR__ . '/runtime/example.sqlite',
    'username' => Env::get('OIKAZE_DB_USER') ?? '',
    'password' => Env::get('OIKAZE_DB_PASS') ?? '',
]);

// default connection for ActiveRecord models (available before controllers boot)
Message::setDb($db);
User::setDb($db);

$debug = filter_var(Env::get('OIKAZE_DEBUG', 'false'), FILTER_VALIDATE_BOOL);

$app = new Application(
    controllerNamespace: 'Example\\controllers',
    config: [
        'viewPath' => __DIR__ . '/views',
        'layout' => 'main',
        'debug' => $debug,
        'envPath' => false, // loaded explicitly above
        'middlewares' => [
            SessionMiddleware::class,
            CsrfMiddleware::class,
            ['class' => AssetsMiddleware::class, 'basePath' => __DIR__ . '/runtime/assets'],
        ],
        'components' => [
            \Oikaze\Web\UrlResolver::class => [
                'class' => \Oikaze\Web\UrlResolver::class,
                'controllerNamespace' => 'Example\\controllers',
                'pathPrefixes' => ['/api/v1' => 'Example\\controllers\\api'],
                'classMap' => ['ai' => \Oikaze\Ai\AiController::class],
            ],
            AiComponentClass::class => [
                'class' => AiComponentClass::class,
                // 'neuron' + apiKey で実 LLM に切替。既定は echo ドライバ（API キー不要のデモ）。
                'driver' => Env::get('OIKAZE_AI_DRIVER', 'echo') ?? 'echo',
                'apiKey' => Env::get('OIKAZE_AI_KEY') ?? '',
                'model' => Env::get('OIKAZE_AI_MODEL', 'claude-sonnet-5-5') ?? 'claude-sonnet-5-5',
            ],
            AssetManager::class => [
                'class' => AssetManager::class,
                'basePath' => __DIR__ . '/runtime/assets',
            ],
            Session::class => [
                'class' => Session::class,
                'name' => 'OIKAZE_EXAMPLE',
                'handler' => [
                    'class' => DbSession::class,
                    'connection' => $db,
                ],
            ],
            AuthUser::class => [
                'class' => AuthUser::class,
                'identityClass' => 'Example\\models\\User',
                'cookieSecret' => Env::get('OIKAZE_COOKIE_SECRET', 'example-secret-change-me') ?? 'example-secret-change-me',
            ],
            \Oikaze\Log\Logger::class => [
                'class' => \Oikaze\Log\Logger::class,
                'path' => __DIR__ . '/runtime/app.log',
            ],
        ],
    ],
);

$app->run();

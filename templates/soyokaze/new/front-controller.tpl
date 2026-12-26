<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

require __DIR__ . '/%VENDOR%/autoload.php';

\Oikaze\Support\Env::load(__DIR__ . '/.env');

use Oikaze\Web\Application;
use Oikaze\Web\CsrfMiddleware;
use Oikaze\Web\Session\Session;
use Oikaze\Web\SessionMiddleware;

$app = new Application(
    controllerNamespace: '%NS%\controllers',
    config: [
        'viewPath' => __DIR__ . '/views',
        'layout' => 'main',
        'debug' => \filter_var(\Oikaze\Support\Env::get('OIKAZE_DEBUG', 'false'), \FILTER_VALIDATE_BOOL),
        'envPath' => false,
        'middlewares' => [
            SessionMiddleware::class,
            CsrfMiddleware::class,
            // Soyokaze Web UI(/soyokaze)のアクセス制御(ガードは /soyokaze 配下のみ)。
            // 既定は 403。.env の OIKAZE_ENABLE_UI=true + OIKAZE_DEBUG=true で有効化し、
            // RBAC の soyokaze 権限(guest ロール付与で全員)を設定:
            //   php %VENDOR_BIN% rbac/init
            //   php %VENDOR_BIN% rbac/grant soyokaze --role=guest
            \Oikaze\Soyokaze\UiAccess::class,
        ],
        'components' => [
            // Soyokaze Web UI の RBAC 判定用(UiAccess は user.can('soyokaze') を確認)。
            \Oikaze\Auth\Rbac\AuthManager::class => [
                'class' => \Oikaze\Auth\Rbac\DbAuthManager::class,
            ],
            \Oikaze\Db\Connection::class => [
                'class' => \Oikaze\Db\Connection::class,
                'dsn' => \Oikaze\Support\Env::get('OIKAZE_DB_DSN', 'sqlite:' . __DIR__ . '/runtime/app.sqlite'),
                'username' => \Oikaze\Support\Env::get('OIKAZE_DB_USER') ?? '',
                'password' => \Oikaze\Support\Env::get('OIKAZE_DB_PASS') ?? '',
            ],
            // Soyokaze Web UI(Gii 相当)を /soyokaze に配線。
            //UrlResolver の components 定義は全体上書きのため controllerNamespace も必須。
            \Oikaze\Web\UrlResolver::class => [
                'class' => \Oikaze\Web\UrlResolver::class,
                'controllerNamespace' => '%NS%\controllers',
                'classMap' => [
                    'soyokaze' => \Oikaze\Soyokaze\UiController::class,
                ],
            ],
            Session::class => [
                'class' => Session::class,
                'name' => '%NS_UPPER%SESSID',
            ],
        ],%MODULES_CONFIG%%SPA_CONFIG%
    ],
);

$app->run();

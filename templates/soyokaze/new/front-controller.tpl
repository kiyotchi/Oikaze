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
        ],
        'components' => [
            Session::class => [
                'class' => Session::class,
                'name' => '%NS_UPPER%SESSID',
            ],
        ],%MODULES_CONFIG%%SPA_CONFIG%
    ],
);

$app->run();

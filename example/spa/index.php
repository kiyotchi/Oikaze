<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

/**
 * Oikaze SPA demo (M34): vanilla preset, no build step.
 * Run: php8.4 -S 127.0.0.1:8090 -t public router.php
 *
 * Features: / (list + add form), /items/:id (detail), deep-link/reload 200,
 * JSON API (/api/v1/items, CSRF-protected POST via the boot token) and
 * static asset serving.
 */
\Oikaze\Support\Env::load(__DIR__ . '/.env');

use Oikaze\Web\Application;
use Oikaze\Web\UrlResolver;
use Oikaze\Web\CsrfMiddleware;
use Oikaze\Web\Session\Session;
use Oikaze\Web\SessionMiddleware;

$app = new Application(
    controllerNamespace: 'SpaDemo\controllers',
    config: [
        'viewPath' => __DIR__ . '/views',
        'debug' => true,
        'envPath' => false,
        'middlewares' => [
            SessionMiddleware::class,
            CsrfMiddleware::class,
        ],
        'components' => [
            UrlResolver::class => [
                'class' => UrlResolver::class,
                'pathPrefixes' => ['/api/v1' => 'SpaDemo\\controllers\\api'],
            ],
            Session::class => [
                'class' => Session::class,
                'name' => 'SPADEMOSESSID',
            ],
        ],
        'spa' => [
            'mountId' => 'oikaze-app',
            'title' => 'Oikaze SPA Demo',
            'shellView' => __DIR__ . '/views/spa/app.php',
            'bundles' => [\SpaDemo\assets\SpaAsset::class],
            'apiPrefixes' => ['/api'],
        ],
    ],
);

$app->run();

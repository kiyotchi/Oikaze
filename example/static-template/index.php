<?php

declare(strict_types=1);

// 静的テンプレート（M17）のテストアプリケーション — フロントコントローラ。
// 実行方法は README.md を参照:
//   php ../../bin/oikaze migrate --path=migrations
//   php -S 127.0.0.1:8080 -t public router.php

require __DIR__ . '/../../vendor/autoload.php';

use Oikaze\Db\Connection;
use Oikaze\Support\Env;
use Oikaze\Web\Application;

Env::load(__DIR__ . '/.env');

$dsn = Env::get('OIKAZE_DB_DSN') ?? 'sqlite:' . __DIR__ . '/runtime/demo.sqlite';
// .env の相対 SQLite パスはこのアプリのディレクトリ基準で解決する
if (str_starts_with($dsn, 'sqlite:') && !str_starts_with($dsn, 'sqlite:/')) {
    $dsn = 'sqlite:' . __DIR__ . '/' . substr($dsn, 7);
}

$db = new Connection(['dsn' => $dsn]);

// コントローラは composer PSR-4 に登録せず、デモ用に直接読み込む
require __DIR__ . '/controllers/SiteController.php';

$app = new Application(
    controllerNamespace: 'StaticTemplateDemo\\controllers',
    config: [
        'viewPath' => __DIR__ . '/views',
        'debug' => filter_var(Env::get('OIKAZE_DEBUG', 'true'), FILTER_VALIDATE_BOOL),
        'envPath' => false, // 上で明示的に読み込み済み
        'staticTemplates' => [
            'enabled' => true,
            'publicPath' => __DIR__ . '/public',
        ],
        'components' => [
            Connection::class => $db,
        ],
    ],
);

$app->run();

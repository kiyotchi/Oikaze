<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Controllers;

use Oikaze\Db\Connection;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;

final class ProfileController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): string
    {
        // one query per render so the debug toolbar SQL count has something to see
        $this->app->container->get(Connection::class)->createCommand()->setSql('SELECT 1')->queryOne();

        return '<h1>first-block</h1><p>second-block</p>';
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;

final class SiteController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): string
    {
        return 'site index';
    }

    public function actionDashboard(): string
    {
        return 'dashboard';
    }

    public function actionInfo(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson(['app' => 'TestSite', 'php' => PHP_VERSION]);
    }
}

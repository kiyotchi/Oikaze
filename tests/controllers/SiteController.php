<?php

declare(strict_types=1);

namespace Oikaze\Tests\controllers;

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
        $this->app->logger->debug('site/index rendered');

        return $this->render('index', ['name' => 'Oikaze']);
    }

    public function actionAbout(): string
    {
        return $this->render('about');
    }

    public function actionInfo(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson(['framework' => 'Oikaze']);
    }

    /**
     * GET /site/redirect -> Location: /site/index
     */
    public function actionRedirect(): \Psr\Http\Message\ResponseInterface
    {
        return $this->redirect('/site/index');
    }
}

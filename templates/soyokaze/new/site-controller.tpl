<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%\controllers;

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
        return $this->render('index', ['name' => '%NAME%']);
    }

    public function actionInfo(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson(['app' => '%NS%', 'php' => PHP_VERSION, 'time' => date(DATE_ATOM)]);
    }
}

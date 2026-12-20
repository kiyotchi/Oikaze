<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Controllers\api;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;

final class ItemsController extends Controller implements RestController
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson(['items' => []]);
    }
}

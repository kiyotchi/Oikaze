<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;

final class DocsController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): string
    {
        return 'docs';
    }
}

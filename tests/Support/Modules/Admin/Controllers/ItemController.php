<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules\Admin\Controllers;

use Oikaze\Web\Controller;
use Oikaze\Web\RestController;

class ItemController extends Controller implements RestController
{
    public function actionIndex(): string
    {
        return 'rest-index';
    }

    public function actionCreate(): string
    {
        return 'rest-create';
    }

    public function actionView(string $id = ''): string
    {
        return 'rest-view:' . $id;
    }

    public function actionUpdate(string $id = ''): string
    {
        return 'rest-update:' . $id;
    }

    public function actionDelete(string $id = ''): string
    {
        return 'rest-delete:' . $id;
    }
}

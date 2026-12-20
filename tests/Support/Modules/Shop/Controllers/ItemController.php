<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules\Shop\Controllers;

use Oikaze\Web\Controller;

class ItemController extends Controller
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionShow(string $id = ''): string
    {
        return 'shop-item-show:' . $id;
    }
}

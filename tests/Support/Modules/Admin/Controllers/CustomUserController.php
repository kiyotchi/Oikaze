<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules\Admin\Controllers;

use Oikaze\Web\Controller;

class CustomUserController extends Controller
{
    public function actionIndex(): string
    {
        return 'custom-user-index';
    }
}

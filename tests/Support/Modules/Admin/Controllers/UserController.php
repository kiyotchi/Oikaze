<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules\Admin\Controllers;

use Oikaze\Web\Controller;

class UserController extends Controller
{
    public function actionIndex(): string
    {
        return $this->render('index', ['name' => 'users']);
    }

    public function actionShow(string $id = ''): string
    {
        return $this->render('show', ['id' => $id]);
    }

    public function actionPlain(): string
    {
        return 'admin-user-plain';
    }

    public function actionModule(): string
    {
        return 'module:' . ($this->module?->id ?? 'none');
    }
}

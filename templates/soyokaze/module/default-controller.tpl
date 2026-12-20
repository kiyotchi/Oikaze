<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %CONTROLLER_NS%;

use Oikaze\Web\Controller;

class DefaultController extends Controller
{
    public function actionIndex(): string
    {
        return $this->render('index', ['moduleId' => '%MODULE_ID%']);
    }
}

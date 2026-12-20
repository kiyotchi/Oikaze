<?php

declare(strict_types=1);

namespace StaticTemplateDemo\controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;

/**
 * ランディングページ（/）と /site 用の最小コントローラ。
 * /site はこのコントローラが優先され、同一 URL の静的テンプレート
 * public/site.php は /site.php でのみ実行される（優先順位のデモ）。
 */
final class SiteController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionInfo(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson([
            'app' => 'static-template-demo',
            'php' => PHP_VERSION,
        ]);
    }
}

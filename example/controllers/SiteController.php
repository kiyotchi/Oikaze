<?php

declare(strict_types=1);

namespace Example\controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Db\Connection;

final class SiteController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(): string
    {
        $connection = new Connection([
            'dsn' => 'sqlite:' . \dirname(__DIR__) . '/runtime/example.sqlite',
        ]);

        $hasMessagesTable = in_array(
            'messages',
            $connection->getSchema()->getTableNames(),
            true,
        );

        $messageCount = $hasMessagesTable
            ? (int) ($connection->createQuery()->select(['cnt' => 'COUNT(*)'])->from('messages')->scalar() ?? 0)
            : 0;

        return $this->render('index', [
            'name' => 'Oikaze',
            'messageCount' => $messageCount,
        ]);
    }

    public function actionAbout(): string
    {
        return $this->render('about');
    }

    public function actionChat(): string
    {
        $this->layout = null;

        return $this->render('chat');
    }

    public function actionInfo(): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson([
            'framework' => 'Oikaze',
            'php' => PHP_VERSION,
            'time' => date(DATE_ATOM),
        ]);
    }
}

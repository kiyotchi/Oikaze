<?php

declare(strict_types=1);

namespace Oikaze\Tests\controllers;

use Oikaze\Db\Connection;
use Oikaze\Tests\Support\Models\Message;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ServerRequestInterface;

/**
 * M3 functional test CRUD controller (mirror of the example MessagesController).
 */
final class MessagesController extends Controller
{
    public function __construct(string $id, Connection $connection, Application $app)
    {
        parent::__construct($id, $app);
        Message::setDb($connection);
    }

    public function actionIndex(): string
    {
        $messages = Message::find()->orderBy(['id' => 'DESC'])->all();

        return $this->render('index', ['messages' => $messages]);
    }

    public function actionCreate(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        $message = new Message();
        $posted = $request !== null ? ($request->getParsedBody() ?? []) : [];

        if ($posted !== []) {
            $message->load($posted);
            $message->created_at = date('Y-m-d H:i:s');

            if ($message->save()) {
                return $this->redirect('/messages');
            }
        }

        return $this->render('create', ['message' => $message]);
    }

    public function actionDelete(int $id): \Psr\Http\Message\ResponseInterface
    {
        $message = Message::findOne($id);
        if ($message !== null) {
            $message->delete();
        }

        return $this->redirect('/messages');
    }
}

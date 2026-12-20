<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Mail\MailerInterface;
use Oikaze\Mail\Message;
use Oikaze\Queue\Pusher;
use Oikaze\Queue\QueueDriverInterface;
use Oikaze\Tests\Support\Jobs\SpyJob;
use Psr\Http\Message\ServerRequestInterface;

final class EchoController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $body = is_array($request?->getParsedBody() ?? null) ? $request->getParsedBody() : [];

        return $this->asJson($body);
    }

    public function actionWhoAmI(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $user = $request?->getAttribute('user');
        $identity = $user !== null ? $user->getIdentity() : null;

        return $this->asText($identity !== null ? 'user:' . $identity->getId() : 'guest');
    }

    public function actionSendStuff(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        $mailer = $this->app->container->get(MailerInterface::class);
        $mailer->send((new Message('target@example.com'))->subject('Hello')->text('demo body'));

        $pusher = new Pusher($this->app->container->get(QueueDriverInterface::class));
        $pusher->push(new SpyJob('queued-label'));

        return $this->asJson(['done' => true]);
    }
}

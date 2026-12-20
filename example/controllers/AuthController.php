<?php

declare(strict_types=1);

namespace Example\controllers;

use Example\models\User;
use Oikaze\Auth\User as AuthUser;
use Oikaze\Db\Connection;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController extends Controller
{
    private Connection $db;

    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
        $this->db = new Connection([
            'dsn' => 'sqlite:' . \dirname(__DIR__) . '/runtime/example.sqlite',
        ]);
        User::setDb($this->db);
    }

    public function actionLogin(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
    {
        /** @var AuthUser|null $auth */
        $auth = $request?->getAttribute('user');
        if ($auth === null) {
            $auth = $this->app->container->get(AuthUser::class);
        }

        $body = $request !== null ? ($request->getParsedBody() ?? []) : [];

        if ($body !== []) {
            $identity = User::find()->where(['email' => (string) ($body['email'] ?? '')])->one();

            if ($identity !== null && password_verify((string) ($body['password'] ?? ''), (string) $identity->password_hash)) {
                $auth->login($identity, rememberMe: (bool) ($body['rememberMe'] ?? false));

                return $this->redirect('/messages');
            }

            return $this->render('login', [
                'error' => 'メールアドレスまたはパスワードが違います。',
                'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
            ]);
        }

        return $this->render('login', [
            'error' => null,
            'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
        ]);
    }

    public function actionLogout(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        /** @var AuthUser|null $auth */
        $auth = $request?->getAttribute('user');
        if ($auth === null) {
            $auth = $this->app->container->get(AuthUser::class);
        }
        $auth->logout();

        return $this->redirect('/');
    }

    public function actionWhoami(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        /** @var AuthUser|null $auth */
        $auth = $request?->getAttribute('user');
        if ($auth === null) {
            $auth = $this->app->container->get(AuthUser::class);
        }

        $identity = $auth->getIdentity();

        return $this->asJson([
            'guest' => $identity === null,
            'id' => $identity?->getId(),
            'name' => $identity?->name,
        ]);
    }
}

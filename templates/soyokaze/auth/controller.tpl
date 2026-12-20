<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);



namespace %CONTROLLER_NS%;



use %MODEL%;

use Oikaze\Auth\User as AuthUser;

use Oikaze\Web\Application;

use Oikaze\Web\Controller;

use Psr\Http\Message\ServerRequestInterface;



final class AuthController extends Controller

{

    public function __construct(string $id, Application $app)

    {

        parent::__construct($id, $app);

    }



    public function actionLogin(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface

    {

        $user = $request?->getAttribute('user') ?? $this->app->container->get(AuthUser::class);

        $body = $request !== null ? (array) ($request->getParsedBody() ?? []) : [];



        if ($body !== []) {

            $identity = User::find()->where(['email' => (string) ($body['email'] ?? '')])->one();



            if ($identity !== null && password_verify((string) ($body['password'] ?? ''), (string) $identity->password_hash)) {

                $user->login($identity, rememberMe: (bool) ($body['rememberMe'] ?? false));



                return $this->redirect('/');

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

        $user = $request?->getAttribute('user') ?? $this->app->container->get(AuthUser::class);

        $user->logout();



        return $this->redirect('/');

    }

}


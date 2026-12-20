<?php

declare(strict_types=1);

namespace Oikaze\Tests\controllers;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ResponseInterface;

final class PostController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    /**
     * GET /post/view/{id}
     */
    public function actionView(int $id): string
    {
        return "View post #{$id}";
    }

    /**
     * GET /post/list
     */
    public function actionList(): ResponseInterface
    {
        return $this->asJson([
            'items' => ['first', 'second'],
        ]);
    }

    public function actionIndex(int $id = 0): string
    {
        return "Post index id={$id}";
    }
}

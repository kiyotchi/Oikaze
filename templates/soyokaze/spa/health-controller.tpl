<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%\controllers\api;

use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Health endpoint wired into the SPA demo (GET %API_PREFIX%/health).
 */
final class HealthController extends Controller implements RestController
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    public function actionIndex(?ServerRequestInterface $request = null): \Psr\Http\Message\ResponseInterface
    {
        return $this->asJson([
            'ok' => true,
            'time' => date(\DATE_ATOM),
            'app' => '%NS%',
        ]);
    }
}

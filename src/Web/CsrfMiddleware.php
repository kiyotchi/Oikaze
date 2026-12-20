<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Base\HttpException;
use Oikaze\Web\Session\SessionStoreInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Double-submit CSRF protection backed by the session.
 * GET requests receive the token via the `csrf_token` request attribute;
 * unsafe methods must present it (body field or header) or get 403.
 *
 * 注意(`/api/`・`/ai/` 既定免除): この免除は「トークン認証(Bearer 等)が前提」
 * という意図です。免除パスでも SessionMiddleware がセッションを復元するため、
 * セッション認証の書き込み系エンドポイントを配置する場合は SameSite=Lax への
 * 依存が残ります。その場合は `$except` から当該プレフィックスを外すか、
 * 書き込み系ルートを別プレフィックスに分離してください(監査指摘の緩和)。
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        public string $tokenName = '_csrf',
        public string $headerName = 'X-CSRF-Token',
        public string $sessionKey = '__csrf',
        /** @var list<string> prefix-exempt paths (auth is token-based there) */
        public array $except = ['/api/', '/ai/'],
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute('session');

        if (!$session instanceof SessionStoreInterface) {
            throw new \RuntimeException(
                'CsrfMiddleware requires SessionMiddleware before it in the pipeline.',
            );
        }

        foreach ($this->except as $prefix) {
            if (str_starts_with($request->getUri()->getPath(), $prefix)) {
                return $handler->handle($request);
            }
        }

        $token = $session->get($this->sessionKey);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $session->set($this->sessionKey, $token);
        }

        $request = $request->withAttribute('csrf_token', $token);

        if (\in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $handler->handle($request);
        }

        $body = $request->getParsedBody();
        $provided = is_array($body) ? ($body[$this->tokenName] ?? null) : null;
        if (!is_string($provided) || $provided === '') {
            $provided = $request->getHeaderLine($this->headerName);
        }

        if ($provided === '' || !hash_equals($token, $provided)) {
            throw new HttpException(403, 'CSRF token mismatch.');
        }

        return $handler->handle($request);
    }
}

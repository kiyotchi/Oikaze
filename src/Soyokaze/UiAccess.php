<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\InvalidConfigException as Conf;
use Oikaze\Base\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Soyokaze UI（/soyokaze）へのアクセス制御。
 *
 * 有効条件:
 *   1. `OIKAZE_ENABLE_UI=true`（.env もしくは環境変数）
 *   2. Application が debug モード（`OIKAZE_DEBUG=true`）
 *   3. RBAC AuthManager が設定されている場合は、ログインユーザーが
 *      `soyokaze` パーミッション（またはロール）を持つこと
 *      （RBAC 未設定時は従来どおり 1・2 のみで許可）
 *
 * それ以外はすべて 403。
 */
final class UiAccess implements MiddlewareInterface
{
    /** optional user component (fallback: request attribute "user" set by SessionMiddleware) */
    public ?\Oikaze\Auth\User $user = null;

    public function __construct(
        public string $envKey = 'OIKAZE_ENABLE_UI',
        public string $debugKey = 'OIKAZE_DEBUG',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!self::enabled()) {
            throw new HttpException(403, 'Soyokaze UI is disabled. Set OIKAZE_ENABLE_UI=true and OIKAZE_DEBUG=true.');
        }

        $user = $this->user;
        if ($user === null) {
            $attribute = $request->getAttribute('user');
            if ($attribute instanceof \Oikaze\Auth\User) {
                $user = $attribute;
            }
        }
        if ($user !== null && !$user->can('soyokaze')) {
            throw new HttpException(403, 'Soyokaze UI requires the "soyokaze" permission.');
        }

        return $handler->handle($request);
    }

    /** 両条件（env + debug）がそろう場合のみ true。 */
    public static function enabled(): bool
    {
        return str_contains(
            strtolower((string) \Oikaze\Support\Env::get('OIKAZE_ENABLE_UI', '')),
            'true',
        ) === true && str_contains(
            strtolower((string) \Oikaze\Support\Env::get('OIKAZE_DEBUG', '')),
            'true',
        ) === true;
    }
}

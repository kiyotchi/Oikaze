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
 * M81: ガードは /soyokaze 配下のみに適用される(ミドルウェアをグローバル配線しても
 * アプリ全体が 403 になることはない)。ユーザー属性が存在する場合(SessionMiddleware
 * 構成では常に付与される)は、RBAC 未設定でも fail-closed で 403(RBAC 付与が必須)。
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
        /** 対象パス。Soyokaze UI 以外のルートには触れない(M81: パススコープ化) */
        public string $pathPrefix = '/soyokaze',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->isTarget($request)) {
            // Soyokaze UI 以外のパス(クエリ r= ルートも含む)は素通し — M81
            return $handler->handle($request);
        }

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

    /** /soyokaze(配下含む・pretty URL と ?r= の両形式)以外はガード対象外。 */
    private function isTarget(ServerRequestInterface $request): bool
    {
        $prefix = rtrim($this->pathPrefix, '/') . '/';
        $path = $request->getUri()->getPath();
        if ($path === $this->pathPrefix || str_starts_with($path, $prefix)) {
            return true;
        }
        // enablePrettyUrl=false の場合、ルートはクエリの r= で表現される
        $route = (string) ($request->getQueryParams()['r'] ?? '');

        return $route === ltrim($this->pathPrefix, '/') || str_starts_with($route, ltrim($prefix, '/'));
    }

    /** 両条件（env + debug）が「本当に true」の場合のみ有効（監査修正: 部分一致廃止）。 */
    public static function enabled(): bool
    {
        return \Oikaze\Support\Env::boolean('OIKAZE_ENABLE_UI', false)
            && \Oikaze\Support\Env::boolean('OIKAZE_DEBUG', false);
    }
}

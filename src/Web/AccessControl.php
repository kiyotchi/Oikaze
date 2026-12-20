<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Auth\User;
use Oikaze\Base\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 access control middleware (M20, Yii2 AccessControl style).
 *
 * Rules are evaluated in order; the first matching rule's `allow` (default
 * true) decides. If no rule matches, access is denied.
 *
 * Rule keys:
 *   allow (bool), actions (list<string>|'*'), verbs (list<string>),
 *   roles (list<string>, '?' guest / '@' authenticated), permissions (list<string>),
 *   ips (list<string>, exact or IPv4 CIDR), matchCallback (callable(request, action): bool)
 *
 * `only` / `except` restrict which actions the middleware checks. The action id
 * is taken from the request attribute `action`, or derived from the URL path
 * (`/{controller}/{action}/...`, default `index`).
 *
 * Denial: denyCallback(request) → Response, else guest + loginUrl → 302,
 * else HttpException(403 or guestStatusCode for guests).
 */
final class AccessControl implements MiddlewareInterface
{
    /** @var User|null user component (fallback: request attribute "user") */
    public mixed $user = null;

    /**
     * @param list<array<string, mixed>> $rules
     * @param list<string> $only
     * @param list<string> $except
     * @param (callable(ServerRequestInterface): ?ResponseInterface)|null $denyCallback
     */
    public function __construct(
        public array $rules = [],
        public array $only = [],
        public array $except = [],
        public ?string $loginUrl = null,
        public int $guestStatusCode = 403,
        public mixed $denyCallback = null,
        mixed $user = null,
    ) {
        $this->user = $user;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->appliesTo($request)) {
            return $handler->handle($request);
        }

        if ($this->evaluate($request)) {
            return $handler->handle($request);
        }

        return $this->deny($request);
    }

    private function resolveAction(ServerRequestInterface $request): string
    {
        $attribute = $request->getAttribute('action');
        if (is_string($attribute) && $attribute !== '') {
            return $attribute;
        }
        $path = trim($request->getUri()->getPath(), '/');
        if ($path === '') {
            return 'index';
        }
        $segments = explode('/', $path);
        if (\count($segments) >= 2 && !ctype_digit($segments[1])) {
            return $segments[1];
        }

        return 'index';
    }

    private function appliesTo(ServerRequestInterface $request): bool
    {
        $action = $this->resolveAction($request);
        if ($this->only !== [] && !in_array($action, $this->only, true)) {
            return false;
        }
        if ($this->except !== [] && in_array($action, $this->except, true)) {
            return false;
        }

        return true;
    }

    private function evaluate(ServerRequestInterface $request): bool
    {
        if ($this->rules === []) {
            return true;
        }
        $action = $this->resolveAction($request);
        foreach ($this->rules as $rule) {
            if (!$this->ruleMatches($rule, $request, $action)) {
                continue;
            }

            return (bool) ($rule['allow'] ?? true);
        }

        return false;
    }

    /**
     * @param array<string, mixed> $rule
     */
    private function ruleMatches(array $rule, ServerRequestInterface $request, string $action): bool
    {
        $actions = $rule['actions'] ?? [];
        if (is_array($actions) && $actions !== []
            && !in_array('*', $actions, true)
            && !in_array($action, $actions, true)
        ) {
            return false;
        }

        $verbs = $rule['verbs'] ?? [];
        if (is_array($verbs) && $verbs !== []) {
            $method = strtoupper($request->getMethod());
            $allowed = array_map(static fn (mixed $v): string => strtoupper((string) $v), $verbs);
            if (!in_array($method, $allowed, true)) {
                return false;
            }
        }

        $ips = $rule['ips'] ?? [];
        if (is_array($ips) && $ips !== []) {
            $params = $request->getServerParams();
            $clientIp = isset($params['REMOTE_ADDR']) && is_string($params['REMOTE_ADDR']) ? $params['REMOTE_ADDR'] : '';
            if ($clientIp === '' || !self::ipMatches($clientIp, $ips)) {
                return false;
            }
        }

        $callback = $rule['matchCallback'] ?? null;
        if (is_callable($callback)) {
            if (!$callback($request, $action)) {
                return false;
            }
        }

        $roles = $rule['roles'] ?? [];
        if (is_array($roles) && $roles !== [] && !$this->matchRoles($roles, $request)) {
            return false;
        }

        $permissions = $rule['permissions'] ?? [];
        if (is_array($permissions) && $permissions !== [] && !$this->matchPermissions($permissions, $request)) {
            return false;
        }

        return true;
    }

    /**
     * @param array<int|string, mixed> $roles
     */
    private function matchRoles(array $roles, ServerRequestInterface $request): bool
    {
        $user = $this->resolveUser($request);
        $isGuest = $user === null || $user->isGuest();

        foreach ($roles as $role) {
            if (!is_string($role)) {
                continue;
            }
            if ($role === '?' && $isGuest) {
                return true;
            }
            if ($role === '@' && !$isGuest) {
                return true;
            }
            if ($isGuest) {
                continue;
            }
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int|string, mixed> $permissions
     */
    private function matchPermissions(array $permissions, ServerRequestInterface $request): bool
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return false;
        }
        foreach ($permissions as $permission) {
            if (is_string($permission) && $user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    private function resolveUser(ServerRequestInterface $request): ?User
    {
        if ($this->user instanceof User) {
            return $this->user;
        }
        $attribute = $request->getAttribute('user');

        return $attribute instanceof User ? $attribute : null;
    }

    private function deny(ServerRequestInterface $request): ResponseInterface
    {
        if (is_callable($this->denyCallback)) {
            $response = ($this->denyCallback)($request);
            if ($response instanceof ResponseInterface) {
                return $response;
            }
        }

        $user = $this->resolveUser($request);
        $isGuest = $user === null || $user->isGuest();

        if ($isGuest && $this->loginUrl !== null && $this->loginUrl !== '') {
            return new Response(302, ['Location' => $this->loginUrl]);
        }

        throw new HttpException($isGuest ? $this->guestStatusCode : 403, 'Access denied.');
    }

    /**
     * @param array<int|string, mixed> $patterns
     */
    private static function ipMatches(string $ip, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (!is_string($pattern) || $pattern === '') {
                continue;
            }
            if ($pattern === '*' || $pattern === $ip) {
                return true;
            }
            if (str_contains($pattern, '/')) {
                [$subnet, $bits] = array_pad(explode('/', $pattern, 2), 2, null);
                if ($bits === null || !ctype_digit($bits)) {
                    continue;
                }
                $ipLong = ip2long($ip);
                $subnetLong = ip2long((string) $subnet);
                if ($ipLong === false || $subnetLong === false) {
                    continue;
                }
                $shift = 32 - (int) $bits;
                $mask = $shift <= 0 ? 0 : (-1 << $shift);
                if (($ipLong & $mask) === ($subnetLong & $mask)) {
                    return true;
                }
            }
        }

        return false;
    }
}

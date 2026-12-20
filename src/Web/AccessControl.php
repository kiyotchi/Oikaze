<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Auth\User;
use Oikaze\Base\HttpException;
use Oikaze\Base\InvalidConfigException;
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
 * is taken from the request attribute `action`, or resolved with the UrlResolver
 * (same logic dispatch will use) — falling back to the URL path heuristic only
 * when routing itself cannot resolve the request.
 *
 * Rules are evaluated in order and **deny by default**: an empty $rules array
 * denies every action (Yii2 semantics — use `['allow' => true]` explicitly).
 *
 * Denial: denyCallback(request) → Response, else guest + loginUrl → 302,
 * else HttpException(403 or guestStatusCode for guests).
 */
final class AccessControl implements MiddlewareInterface
{
    /** @var User|null user component (fallback: request attribute "user") */
    public mixed $user = null;

    /** Route resolver used to derive the real action id (same logic dispatch uses). */
    public ?UrlResolver $urlResolver = null;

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
        ?UrlResolver $urlResolver = null,
    ) {
        $this->user = $user;
        $this->urlResolver = $urlResolver;
        foreach ($this->rules as $index => $rule) {
            if (!is_array($rule)) {
                throw new InvalidConfigException('AccessControl rules must be arrays.');
            }
            foreach (['actions', 'verbs', 'ips', 'roles', 'permissions'] as $key) {
                $value = $rule[$key] ?? null;
                if (array_key_exists($key, $rule) && !is_array($value) && $value !== '*') {
                    throw new InvalidConfigException("AccessControl rule $index: \"$key\" must be an array or '*'.");
                }
            }
        }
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
        if ($this->urlResolver !== null) {
            try {
                $resolved = $this->urlResolver->resolveRequest($request);
                if (is_string($resolved['action']) && $resolved['action'] !== '') {
                    return $resolved['action'];
                }
            } catch (\Throwable) {
                // unroutable path: fall back to the URL heuristic below
                // (dispatch will fail with 404 for these anyway)
            }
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
            return false; // fail closed: an empty rules list denies everything (Yii2 semantics)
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
     * @param array<int|string, mixed> $patterns exact IPs ('*', IPv4, IPv6) or
     *                                              CIDR ranges (IPv4 and IPv6)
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
                if (!is_string($bits) || !ctype_digit($bits) || (int) $bits === 0) {
                    continue; // reject malformed/zero masks so they cannot widen the rule
                }
                $ipBin = @inet_pton($ip);
                $subnetBin = @inet_pton($subnet);
                if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
                    continue; // families differ (v4 vs v6) — never widen the match
                }
                $maxBits = strlen($ipBin) * 8;
                $requestedBits = (int) $bits;
                if ($requestedBits > $maxBits) {
                    continue;
                }
                if (self::prefixesMatch($ipBin, $subnetBin, $requestedBits)) {
                    return true;
                }
            } elseif (@inet_pton($ip) === @inet_pton($pattern) && @inet_pton($pattern) !== false) {
                return true; // exact match, normalized (IPv6 compact/compressed forms)
            }
        }

        return false;
    }

    private static function prefixesMatch(string $a, string $b, int $bits): bool
    {
        $fullBytes = intdiv($bits, 8);
        $remainder = $bits % 8;
        if ($fullBytes > 0 && substr_compare($a, $b, 0, $fullBytes) !== 0) {
            return false;
        }
        if ($remainder === 0) {
            return true;
        }
        $mask = 0xFF << (8 - $remainder) & 0xFF;

        return (ord($a[$fullBytes]) & $mask) === (ord($b[$fullBytes]) & $mask);
    }
}

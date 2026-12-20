<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Base\InvalidConfigException;

/**
 * Yii2-style URL rule (M21).
 *
 *   new UrlRule('post/<id:\d+>', 'post/view');
 *   new UrlRule('<controller:\w+>/<action:\w+>', '<controller>/<action>');
 *   new UrlRule('post/<id:\d+>/<page:\d+>', 'post/index', ['page' => '1']);
 *
 * Pattern tokens:
 *   <name>          matches [^/]+
 *   <name:regex>    matches the given regex fragment
 *
 * `parseRequest()` returns `['route' => string, 'params' => array]` or null.
 * `createUrl()` builds a path (with extra params as a query string) or null
 * when the rule does not apply / a required token is missing.
 */
final class UrlRule
{
    /** @var list<string> pattern token names in order */
    private array $patternParams = [];

    /** @var list<string> route placeholder names in order */
    private array $routeParams = [];

    private string $patternRegex = '';

    private string $routeRegex = '';

    /**
     * @param array<string, mixed> $defaults token defaults (used when a param is omitted in createUrl)
     */
    public function __construct(
        public readonly string $pattern,
        public readonly string $route,
        public readonly array $defaults = [],
    ) {
        $this->compilePattern();
        $this->compileRoute();
    }

    private function compilePattern(): void
    {
        $pattern = trim($this->pattern, '/');
        $parts = preg_split('/(<[^>]+>)/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new InvalidConfigException('Unable to parse URL rule pattern "' . $this->pattern . '".');
        }

        $regex = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<' && str_ends_with($part, '>')) {
                $inner = substr($part, 1, -1);
                $colon = strpos($inner, ':');
                if ($colon === false) {
                    $name = $inner;
                    $fragment = '[^/]+';
                } else {
                    $name = substr($inner, 0, $colon);
                    $fragment = substr($inner, $colon + 1);
                }
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
                    throw new InvalidConfigException('Invalid token name "' . $name . '" in URL rule pattern "' . $this->pattern . '".');
                }
                $this->patternParams[] = $name;
                $regex .= '(?P<' . $name . '>' . $fragment . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        $this->patternRegex = '#^' . $regex . '$#u';
    }

    private function compileRoute(): void
    {
        $route = trim($this->route, '/');
        $parts = preg_split('/(<[A-Za-z_][A-Za-z0-9_]*>)/', $route, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new InvalidConfigException('Unable to parse URL rule route "' . $this->route . '".');
        }

        $regex = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<' && str_ends_with($part, '>')) {
                $name = substr($part, 1, -1);
                $this->routeParams[] = $name;
                $regex .= '(?P<' . $name . '>[^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        $this->routeRegex = '#^' . $regex . '$#u';
    }

    /**
     * Matches a URL path against this rule.
     *
     * @return array{route: string, params: array<string, mixed>}|null
     */
    public function parseRequest(string $path): ?array
    {
        $path = trim($path, '/');
        $matches = [];
        if (preg_match($this->patternRegex, $path, $matches) !== 1) {
            return null;
        }

        $values = [];
        foreach ($this->patternParams as $name) {
            $raw = $matches[$name] ?? '';
            if (is_string($raw) && $raw !== '') {
                $values[$name] = rawurldecode($raw);
            } elseif (array_key_exists($name, $this->defaults)) {
                $values[$name] = $this->defaults[$name];
            } else {
                return null;
            }
        }
        $routeSource = $values + $this->defaults;

        $used = [];
        $route = preg_replace_callback(
            '/<([A-Za-z_][A-Za-z0-9_]*)>/',
            static function (array $m) use ($routeSource, &$used): string {
                $name = $m[1];
                $used[$name] = true;

                return array_key_exists($name, $routeSource) ? (string) $routeSource[$name] : '<' . $name . '>';
            },
            trim($this->route, '/'),
        );
        if (!is_string($route) || preg_match('/<[A-Za-z_][A-Za-z0-9_]*>/', $route) === 1) {
            return null;
        }

        $params = [];
        foreach ($values as $name => $value) {
            if (!isset($used[$name])) {
                $params[$name] = $value;
            }
        }

        return ['route' => trim($route, '/'), 'params' => $params];
    }

    /**
     * Builds a URL path for a route/params pair, or null when this rule does
     * not match the route (or a required token is missing).
     *
     * @param array<string, mixed> $params
     */
    public function createUrl(string $route, array $params = []): ?string
    {
        $route = trim($route, '/');
        $matches = [];
        if (preg_match($this->routeRegex, $route, $matches) !== 1) {
            return null;
        }

        $routeValues = [];
        foreach ($this->routeParams as $name) {
            $routeValues[$name] = rawurldecode($matches[$name] ?? '');
        }

        $remaining = $params;
        $values = [];
        foreach ($this->patternParams as $name) {
            if (array_key_exists($name, $params)) {
                $value = $params[$name];
                unset($remaining[$name]);
            } elseif (array_key_exists($name, $routeValues)) {
                $value = $routeValues[$name];
                unset($remaining[$name]);
            } elseif (array_key_exists($name, $this->defaults)) {
                $value = $this->defaults[$name];
            } else {
                return null;
            }

            if (!is_scalar($value) && !$value instanceof \Stringable) {
                return null;
            }
            $values[$name] = (string) $value;
        }

        foreach ($this->routeParams as $name) {
            unset($remaining[$name]);
        }

        $path = preg_replace_callback(
            '/<([A-Za-z_][A-Za-z0-9_]*)(?::[^>]+)?>/',
            static fn (array $m): string => rawurlencode($values[$m[1]] ?? ''),
            trim($this->pattern, '/'),
        );
        if (!is_string($path)) {
            return null;
        }

        $url = '/' . ltrim($path, '/');
        $query = http_build_query($remaining, '', '&', PHP_QUERY_RFC3986);

        return $query === '' ? $url : $url . '?' . $query;
    }
}

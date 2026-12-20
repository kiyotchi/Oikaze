<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Base\Inflector;
use Oikaze\Web\UrlResolver;

/**
 * `route/list`: prints the resolved URL map of an application —
 * convention-based controller routes (scanned from the psr-4 directory),
 * UrlResolver `pathPrefixes` / `rules` / `classMap`, static templates and
 * the SPA fallback state.
 *
 *   bin/oikaze route/list [--namespace=app\controllers] [--components=config/app.php] [--json]
 *
 * `--components` is an optional PHP file returning an overrides array
 * (`[UrlResolver::class => ['pathPrefixes' => [...], ...]]`). Controllers
 * that are not autoloadable are listed without actions (shown as `-`).
 */
final class RouteListCommand extends Command
{
    public function name(): string
    {
        return 'route/list';
    }

    public function describe(): string
    {
        return 'List application routes (controllers, path prefixes, URL rules, static templates, SPA fallback; --json for machine output)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--namespace=NS' => 'controller namespace (default: app\\controllers)',
            '--components=FILE' => 'PHP file returning component overrides ([UrlResolver::class => [...]])',
            '--json' => 'print machine-readable JSON instead of a table',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $namespace = $this->optValue($args, 'namespace') ?? 'app\\controllers';
        $componentsFile = $this->optValue($args, 'components');
        $resolver = $this->buildResolver($namespace, is_string($componentsFile) ? $componentsFile : null);

        $rows = $this->collect($resolver);

        if ($this->hasFlag($args, '--json')) {
            echo (string) json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";

            return 0;
        }

        $this->table($rows, ['type', 'route', 'target']);

        return 0;
    }

    /**
     * @param UrlResolver $resolver
     * @return list<array{type: string, route: string, target: string}>
     */
    private function collect(UrlResolver $resolver): array
    {
        $rows = [];

        // controllers: resolver namespace + each pathPrefix namespace
        $namespaces = array_values(array_unique(array_merge(
            [$resolver->controllerNamespace],
            array_map('strval', array_values($resolver->pathPrefixes)),
        )));
        foreach ($namespaces as $candidate) {
            foreach ($this->scanControllers($candidate) as $controller) {
                foreach ($controller['actions'] as $action) {
                    $actionId = Inflector::camel2id(str_replace('action', '', $action));
                    $base = '/' . str_replace('\\', '/', $controller['id']);
                    $rows[] = [
                        'type' => 'controller',
                        'route' => $actionId === 'index' ? $base : rtrim($base, '/') . '/' . $actionId,
                        'target' => $controller['class'] . '::' . $action . '()',
                    ];
                }
            }
        }

        foreach ($resolver->pathPrefixes as $prefix => $prefixNamespace) {
            $rows[] = ['type' => 'prefix', 'route' => (string) $prefix . '/*', 'target' => (string) $prefixNamespace];
        }

        foreach ($resolver->rules as $pattern => $route) {
            if (is_array($route)) {
                $route = (string) ($route['route'] ?? '');
            }
            $rows[] = ['type' => 'rule', 'route' => (string) $pattern, 'target' => (string) $route];
        }

        foreach ($resolver->classMap as $route => $class) {
            $rows[] = ['type' => 'classMap', 'route' => (string) $route, 'target' => (string) $class];
        }

        // static templates (M17): public/*.php beside the views
        $publicPath = getcwd() . '/public';
        if (is_dir($publicPath)) {
            foreach (glob($publicPath . '/*.php') ?: [] as $file) {
                $name = basename((string) $file);
                if ($name === 'index.php') {
                    continue; // front controller entry is not a page
                }
                $rows[] = [
                    'type' => 'static-template',
                    'route' => '/' . preg_replace('/\.php$/', '', $name),
                    'target' => (string) $file,
                ];
            }
        }

        // SPA fallback state (best effort: front controller mentions the spa config)
        $spaEnabled = is_file(getcwd() . '/index.php')
            && str_contains((string) file_get_contents(getcwd() . '/index.php'), "'spa' =>");
        $rows[] = ['type' => 'spa-fallback', 'route' => '*', 'target' => $spaEnabled ? 'SPA shell' : 'disabled'];

        return $rows;
    }

    private function buildResolver(string $namespace, ?string $componentsFile): UrlResolver
    {
        $resolverConfig = [];
        if ($componentsFile !== null) {
            if (!is_file($componentsFile)) {
                throw new \RuntimeException("Components file \"$componentsFile\" does not exist.");
            }
            $required = require $componentsFile;
            if (is_array($required) && is_array($required[UrlResolver::class] ?? null)) {
                $resolverConfig = $required[UrlResolver::class];
            }
        }

        return new UrlResolver(
            controllerNamespace: is_string($resolverConfig['controllerNamespace'] ?? null)
                ? $resolverConfig['controllerNamespace']
                : $namespace,
            pathPrefixes: is_array($resolverConfig['pathPrefixes'] ?? null) ? $resolverConfig['pathPrefixes'] : [],
            rules: is_array($resolverConfig['rules'] ?? null) ? $resolverConfig['rules'] : [],
            classMap: is_array($resolverConfig['classMap'] ?? null) ? $resolverConfig['classMap'] : [],
        );
    }

    /**
     * Controller classes of a namespace: glob the psr-4 directory; loadable
     * classes yield their public action* methods.
     *
     * @return list<array{id: string, class: string, actions: list<string>}>
     */
    private function scanControllers(string $namespace): array
    {
        $dir = $this->psr4DirFor($namespace);
        if ($dir === null || !is_dir($dir)) {
            return [];
        }

        $controllers = [];
        /** @var list<string> $files */
        $files = glob($dir . '/*Controller.php') ?: [];
        /** @var list<string> $nested */
        $nested = glob($dir . '/*/*Controller.php') ?: [];
        foreach (array_merge($files, $nested) as $file) {
            $relative = substr((string) $file, strlen($dir) + 1, -4); // e.g. api/Items
            $fqcn = $namespace . '\\' . str_replace('/', '\\', $relative);
            $base = basename($relative);
            $id = lcfirst(preg_replace('/Controller$/', '', $base) ?? $base);

            $actions = [];
            if (class_exists($fqcn)) {
                foreach ((new \ReflectionClass($fqcn))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    if (str_starts_with($method->getName(), 'action') && !$method->isStatic() && !$method->getDeclaringClass()->isTrait()) {
                        $actions[] = $method->getName();
                    }
                }
                sort($actions);
            }

            $controllers[] = [
                'id' => $relative === $base ? $id : $id, // short ids keep API nested paths visible via prefix rows
                'class' => $fqcn,
                'actions' => $actions,
            ];
        }

        usort($controllers, static fn (array $a, array $b): int => strcmp((string) $a['id'], (string) $b['id']));

        return $controllers;
    }

    /** Resolve a namespace to its psr-4 directory via the nearest composer.json. */
    private function psr4DirFor(string $namespace): ?string
    {
        $composer = $this->findComposerJson((string) (getcwd() ?: '.'));
        if ($composer === null) {
            return null;
        }

        $json = json_decode((string) file_get_contents($composer), true);
        $maps = array_filter([
            ...((array) ($json['autoload']['psr-4'] ?? [])),
            ...((array) ($json['autoload-dev']['psr-4'] ?? [])),
        ]);
        if ($maps === []) {
            return null;
        }

        $best = null;
        foreach ($maps as $prefix => $dir) {
            if (!is_string($prefix) || !is_string($dir)) {
                continue;
            }
            if (str_starts_with($namespace . '\\', $prefix)
                && ($best === null || strlen($prefix) > strlen($best['prefix']))) {
                $best = ['prefix' => $prefix, 'dir' => rtrim($dir, '/')];
            }
        }
        if ($best === null) {
            return null;
        }

        $base = dirname($composer);
        $dir = $base . '/' . $best['dir'];
        $rest = substr($namespace . '\\', strlen($best['prefix']));

        return $rest !== '' ? $dir . '/' . str_replace('\\', '/', rtrim($rest, '\\')) : $dir;
    }

    private function findComposerJson(string $searchDir): ?string
    {
        $current = realpath($searchDir) ?: $searchDir;
        while (true) {
            $candidate = $current . '/composer.json';
            if (is_file($candidate)) {
                return $candidate;
            }
            $parent = dirname($current);
            if ($parent === $current) {
                return null;
            }
            $current = $parent;
        }
    }
}

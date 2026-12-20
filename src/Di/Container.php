<?php

declare(strict_types=1);

namespace Oikaze\Di;

use Oikaze\Base\Component;
use Oikaze\Base\NotFoundException;
use Psr\Container\ContainerInterface;

/**
 * PSR-11 compatible dependency injection container.
 *
 * Definitions follow the Yii2 configuration format:
 *
 * ```php
 * $container = new Container([
 *     'logger' => ['class' => Logger::class, 'path' => '/tmp/app.log'], // singleton by definition
 *     'db'     => Db::class,                                           // instance created lazily
 * ]);
 * $container->create(User::class, ['id' => 5]); // always a new instance
 * ```
 */
final class Container implements ContainerInterface
{
    /** @var array<string, mixed> */
    private array $definitions = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var list<string> classes currently being built (circular reference detection) */
    private array $building = [];

    /**
     * @param array<string, mixed> $definitions
     */
    public function __construct(array $definitions = [])
    {
        foreach ($definitions as $id => $definition) {
            $this->set((string) $id, $definition);
        }
    }

    /**
     * Registers (or replaces) a definition. Objects (other than closures) are
     * treated as shared instances.
     */
    public function set(string $id, mixed $definition): void
    {
        if (is_object($definition) && !$definition instanceof \Closure) {
            unset($this->definitions[$id]);
            $this->instances[$id] = $definition;

            return;
        }
        unset($this->instances[$id]);
        $this->definitions[$id] = $definition;
    }

    /**
     * Returns a shared instance built from the registered definition.
     */
    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (array_key_exists($id, $this->definitions)) {
            $definition = $this->definitions[$id];

            if ($definition instanceof \Closure) {
                $object = $definition($this);
            } elseif (is_array($definition)) {
                $class = $definition['class'] ?? null;
                if (!is_string($class) || $class === '') {
                    throw new InvalidConfigException("Definition \"$id\" requires a \"class\" key.");
                }
                $config = $definition;
                unset($config['class']);
                $object = $this->build($class, $config);
            } elseif (is_string($definition)) {
                if ($definition === $id) {
                    // self-referencing definition: treat as the class itself
                    $object = $this->build($definition, []);
                } else {
                    $object = $this->has($definition)
                        ? $this->get($definition)
                        : $this->build($definition, []);
                }
            } else {
                throw new InvalidConfigException("Definition \"$id\" has an invalid type.");
            }

            return $this->instances[$id] = $object;
        }

        if (class_exists($id)) {
            return $this->build($id, []);
        }

        throw new NotFoundException("No definition or class found for \"$id\".");
    }

    /**
     * Creates a fresh instance, resolving constructor dependencies from the container.
     *
     * @param array<string, mixed> $params
     */
    public function create(string $class, array $params = []): object
    {
        return $this->build($class, $params);
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id])
            || array_key_exists($id, $this->definitions)
            || class_exists($id);
    }

    /**
     * Whether a definition/instance was explicitly registered (unlike has(),
     * this does not fall back to class_exists() autowiring).
     */
    public function hasDefinition(string $id): bool
    {
        return isset($this->instances[$id]) || array_key_exists($id, $this->definitions);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function build(string $class, array $config): object
    {
        if (in_array($class, $this->building, true)) {
            throw new InvalidConfigException("Circular dependency detected: $class is currently being built.");
        }
        $this->building[] = $class;

        try {
            // 監査修正: \assert は本番(zend.assertions=-1)で no-op になり未知クラスが
            // 生の ReflectionException になるため、明示的に検証する
            if (!class_exists($class) && !interface_exists($class)) {
                throw new InvalidConfigException("Class \"$class\" does not exist and cannot be built.");
            }
            $reflection = new \ReflectionClass($class);
            if (!$reflection->isInstantiable()) {
                throw new InvalidConfigException("Class \"$class\" is not instantiable.");
            }

            $constructor = $reflection->getConstructor();
            if ($constructor === null) {
                $object = new $class();
            } else {
                $arguments = $this->resolveArguments($constructor, $config);
                // named arguments: omitted defaults keep their own default value
                $object = new $class(...$arguments);

                foreach ($constructor->getParameters() as $parameter) {
                    unset($config[$parameter->getName()]);
                }
            }

            foreach ($config as $name => $value) {
                $this->applyProperty($object, (string) $name, $value);
            }

            return $object;
        } finally {
            array_pop($this->building);
        }
    }

    /**
     * Resolves a value used as a constructor/service argument:
     * nested definitions (['class' => ...]) are built, other values returned as-is.
     */
    private function resolveValue(mixed $value): mixed
    {
        if (is_array($value) && isset($value['class']) && is_string($value['class'])) {
            $config = $value;
            unset($config['class']);

            return $this->build($value['class'], $config);
        }

        return $value;
    }

    /**
     * Resolves constructor arguments: matches `$params` entries by parameter name,
     * then resolves class-typed parameters via the container, then falls back to
     * default values / nullable.
     *
     * @param array<string, mixed> $params
     * @return list<mixed>
     */
    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function resolveArguments(\ReflectionMethod $constructor, array $params): array
    {
        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $params)) {
                $arguments[$name] = $this->resolveValue($params[$name]);
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $class = $type->getName();
                if ($this->has($class)) {
                    $arguments[$name] = $this->get($class);

                    continue;
                }

                // unregistered class/interface types fall back to default or null
                if ($parameter->isDefaultValueAvailable()) {
                    continue;
                }
                if ($parameter->allowsNull()) {
                    $arguments[$name] = null;

                    continue;
                }

                $current = $this->building === [] ? $class : (string) $this->building[0];
                throw new InvalidConfigException(
                    "Class or interface \"$class\" required by $current::$name could not be resolved.",
                );
            }

            if ($parameter->isDefaultValueAvailable()) {
                continue; // keep the declared default (named-argument call)
            }

            if ($parameter->allowsNull()) {
                $arguments[$name] = null;
                continue;
            }

            $owner = $this->building === [] ? 'container' : (string) $this->building[0];
            throw new InvalidConfigException(
                "Constructor parameter \"$name\" of \"$owner\" could not be resolved.",
            );
        }

        return $arguments;
    }

    private function applyProperty(object $object, string $name, mixed $value): void
    {
        if ($name === 'class') {
            return;
        }

        if (str_starts_with($name, 'on ')) {
            if ($object instanceof Component) {
                $object->on(substr($name, 3), $value);

                return;
            }
            throw new InvalidConfigException("Event handlers can only be attached to components ($name).");
        }

        $setter = 'set' . ucfirst($name);
        if (method_exists($object, $setter) && is_callable([$object, $setter])) {
            $object->$setter($value);

            return;
        }

        if (property_exists($object, $name) && (new \ReflectionProperty($object, $name))->isPublic()) {
            $object->$name = $value;

            return;
        }

        if ($object instanceof Component) {
            $object->set($name, $value);

            return;
        }

        throw new InvalidConfigException(
            "Unknown property \"$name\" for class \"" . $object::class . '".',
        );
    }
}

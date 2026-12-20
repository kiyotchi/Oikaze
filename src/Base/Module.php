<?php

declare(strict_types=1);

namespace Oikaze\Base;

use Oikaze\Di\Container;
use Oikaze\Web\Controller;

/**
 * Application module (M25, Yii2-style): groups controllers/views under an
 * URL prefix and can contain nested child modules.
 *
 *   class AdminModule extends Module
 *   {
 *       public string $controllerNamespace = 'App\\modules\\admin\\controllers';
 *       public ?string $layout = 'admin';
 *   }
 *
 *   // Application config
 *   'modules' => [
 *       'admin' => ['class' => AdminModule::class, 'viewPath' => __DIR__ . '/modules/admin/views'],
 *   ],
 *
 * URL: /admin/user/view/1 → AdminModule → UserController::actionView(id: '1')
 */
class Module extends Component
{
    public string $id = '';

    public string $basePath = '';

    public string $controllerNamespace = '';

    public string $viewPath = '';

    /** module layout name (null = inherit parent module / application layout) */
    public ?string $layout = null;

    /** controller used for the module root URL (/{module}) */
    public string $defaultController = 'default';

    /** @var array<string, Module|array<string, mixed>|string> child module definitions (or instances after init) */
    public array $modules = [];

    public ?Module $parent = null;

    public ?Container $container = null;

    /** @var array<string, Module> */
    private array $moduleInstances = [];

    /**
     * Hook called after configuration/parent assignment (override as needed).
     */
    public function init(): void
    {
    }

    /**
     * Builds a module from a class name, config array or existing instance.
     *
     * @param Module|array<string, mixed>|string $definition
     */
    public static function instantiate(string $id, Module|array|string $definition, ?Container $container = null, ?Module $parent = null): Module
    {
        if ($definition instanceof Module) {
            $module = $definition;
        } else {
            if (is_string($definition)) {
                $class = $definition;
                $config = [];
            } else {
                $class = $definition['class'] ?? Module::class;
                $config = $definition;
                unset($config['class']);
            }
            if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, Module::class)) {
                throw new InvalidConfigException('Module class "'
                    . (is_string($class) ? $class : gettype($class)) . '" must extend ' . Module::class . '.');
            }

            if ($container !== null) {
                $created = $container->create($class, $config);
                \assert($created instanceof Module);
                $module = $created;
            } else {
                /** @var Module $module */
                $module = new $class();
                if ($config !== []) {
                    $module->configure($config);
                }
            }
        }

        $module->id = $id;
        $module->container = $container;
        $module->parent = $parent;
        $module->init();

        $definitions = $module->modules;
        foreach ($definitions as $childId => $childDefinition) {
            if (!isset($module->moduleInstances[(string) $childId])) {
                if ($childDefinition instanceof Module) {
                    $module->moduleInstances[(string) $childId] = $childDefinition;
                } else {
                    $module->moduleInstances[(string) $childId] = self::instantiate(
                        (string) $childId,
                        $childDefinition,
                        $container,
                        $module,
                    );
                }
            }
        }

        return $module;
    }

    /**
     * Dynamically adds a child module.
     *
     * @param Module|array<string, mixed>|string $definition
     */
    public function addModule(string $id, Module|array|string $definition): Module
    {
        $module = self::instantiate($id, $definition, $this->container, $this);
        $this->moduleInstances[$id] = $module;
        $this->modules[$id] = $module;

        return $module;
    }

    /**
     * Returns child modules (instances).
     *
     * @return array<string, Module>
     */
    public function getModules(): array
    {
        return $this->moduleInstances;
    }

    /**
     * Looks up a child module by id; nested ids may use "a/b" notation.
     */
    public function getModule(string $id): ?Module
    {
        $parts = explode('/', trim($id, '/'));
        $instances = $this->moduleInstances;
        $found = null;
        foreach ($parts as $part) {
            $found = $instances[$part] ?? null;
            if ($found === null) {
                return null;
            }
            $instances = $found->getModules();
        }

        return $found;
    }

    public function hasModule(string $id): bool
    {
        return $this->getModule($id) !== null;
    }

    /**
     * Resolves and creates the controller for an id within this module.
     */
    public function createController(string $id): Controller
    {
        $class = ($this->controllerNamespace === '' ? '' : rtrim($this->controllerNamespace, '\\') . '\\')
            . Inflector::id2Pascal($id) . 'Controller';
        if (!class_exists($class)) {
            throw new NotFoundException("Unable to resolve controller \"$id\" in module \"{$this->id}\".");
        }
        if ($this->container === null) {
            throw new InvalidConfigException("Module \"{$this->id}\" has no container to create controllers.");
        }

        $controller = $this->container->create($class, ['id' => $id]);
        if (!$controller instanceof Controller) {
            throw new InvalidConfigException("Class \"$class\" is not a " . Controller::class . '.');
        }
        $controller->module = $this;

        return $controller;
    }

    /**
     * Module view directory (explicit viewPath, else {basePath}/views).
     */
    public function getViewPath(): string
    {
        if ($this->viewPath !== '') {
            return rtrim($this->viewPath, '/');
        }
        if ($this->basePath !== '') {
            return rtrim($this->basePath, '/') . '/views';
        }

        return '';
    }

    /**
     * Effective layout: own layout or inherited from the parent module chain.
     */
    public function getLayout(): ?string
    {
        if ($this->layout !== null && $this->layout !== '') {
            return $this->layout;
        }

        return $this->parent?->getLayout();
    }
}

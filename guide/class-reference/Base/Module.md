# class Oikaze\Base\Module

Application module (M25, Yii2-style): groups controllers/views under an URL prefix and can contain nested child modules

```php
Module extends Component
```

```php
namespace Oikaze\Base;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$basePath: string` |  |
| `$container: ?Oikaze\Di\Container` |  |
| `$controllerNamespace: string` |  |
| `$defaultController: string` | controller used for the module root URL (/{module}) |
| `$id: string` |  |
| `$layout: ?string` | module layout name (null = inherit parent module / application layout) |
| `$modules: array` |  |
| `$parent: ?self` |  |
| `$viewPath: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->addModule(string $id, Oikaze\Base\Module|array|string $definition) : self` | Dynamically adds a child module |
| `->createController(string $id) : Oikaze\Web\Controller` | Resolves and creates the controller for an id within this module |
| `->getLayout() : ?string` | Effective layout: own layout or inherited from the parent module chain |
| `->getModule(string $id) : ?self` | Looks up a child module by id; nested ids may use "a/b" notation |
| `->getModules() : array` | Returns child modules (instances) |
| `->getViewPath() : string` | Module view directory (explicit viewPath, else {basePath}/views) |
| `->hasModule(string $id) : bool` | — |
| `->init() : void` | Hook called after configuration/parent assignment (override as needed) |
| `Module::instantiate(string $id, Oikaze\Base\Module|array|string $definition, ?Oikaze\Di\Container $container = null, ?self $parent = null) : self` | Builds a module from a class name, config array or existing instance |

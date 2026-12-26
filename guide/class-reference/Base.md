# Oikaze\Base

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [Behavior](./Base/Behavior.md) | abstract class | Base class for component behaviors (M22, Yii2-style) |
| [Component](./Base/Component.md) | abstract class | Base class for framework components |
| [Exception](./Base/Exception.md) | class |  |
| [FormModel](./Base/FormModel.md) | abstract class | Form model: attributes live in declared (typed) properties, values are mass-assigned from POST-like arrays, and rules() validate them |
| [Formatter](./Base/Formatter.md) | class | Locale-aware formatter (M31) roughly matching Yii2's Formatter: |
| [HttpException](./Base/HttpException.md) | class | An exception carrying an HTTP status code, meant to be converted into a response |
| [I18N](./Base/I18N.md) | class | Message catalog runtime (M14 lightweight → M15 full catalog loader) |
| [Inflector](./Base/Inflector.md) | class | Inflector: case conversions and URL segment naming utilities |
| [InvalidConfigException](./Base/InvalidConfigException.md) | class |  |
| [InvalidRouteException](./Base/InvalidRouteException.md) | class | Thrown when a route cannot be resolved to an existing controller/action |
| [Module](./Base/Module.md) | class | Application module (M25, Yii2-style): groups controllers/views under an URL prefix and can contain nested child modules |
| [NotFoundException](./Base/NotFoundException.md) | class | Thrown when a route or container entry cannot be found (maps to HTTP 404) |
| [UnknownPropertyException](./Base/UnknownPropertyException.md) | class |  |
| [ValidatableTrait](./Base/ValidatableTrait.md) | trait | Shared validation behaviour for ActiveRecord and FormModel: rules parsing, scenario handling and error collection. The class using this trait must provide rules() and attribute labels |

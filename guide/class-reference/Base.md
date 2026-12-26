# Oikaze\Base

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| Behavior | abstract class | Base class for component behaviors (M22, Yii2-style) |
| Component | abstract class | Base class for framework components |
| Exception | class |  |
| FormModel | abstract class | Form model: attributes live in declared (typed) properties, values are mass-assigned from POST-like arrays, and rules() validate them |
| Formatter | class | Locale-aware formatter (M31) roughly matching Yii2's Formatter: |
| HttpException | class | An exception carrying an HTTP status code, meant to be converted into a response |
| I18N | class | Message catalog runtime (M14 lightweight → M15 full catalog loader) |
| Inflector | class | Inflector: case conversions and URL segment naming utilities |
| InvalidConfigException | class |  |
| InvalidRouteException | class | Thrown when a route cannot be resolved to an existing controller/action |
| Module | class | Application module (M25, Yii2-style): groups controllers/views under an URL prefix and can contain nested child modules |
| NotFoundException | class | Thrown when a route or container entry cannot be found (maps to HTTP 404) |
| UnknownPropertyException | class |  |
| ValidatableTrait | trait | Shared validation behaviour for ActiveRecord and FormModel: rules parsing, scenario handling and error collection. The class using this trait must provide rules() and attribute labels |

# Oikaze\Validators

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [BooleanValidator](./BooleanValidator.md) | class |  |
| [CaptchaValidator](./CaptchaValidator.md) | class | Validates the attribute against the CAPTCHA code rendered by {@see \Oikaze\Web\Captcha::svg()}: |
| [CompareValidator](./CompareValidator.md) | class |  |
| [DateValidator](./DateValidator.md) | class | Format-based date/time validator (M26). The factory keys 'date', 'datetime' and 'time' map to the specialised subclasses (default 'type' differs) |
| [DatetimeValidator](./DatetimeValidator.md) | class |  |
| [DefaultValueValidator](./DefaultValueValidator.md) | class |  |
| [EachValidator](./EachValidator.md) | class | Validates each element of an array attribute with a sub-rule: |
| [EmailValidator](./EmailValidator.md) | class |  |
| [ExistValidator](./ExistValidator.md) | class |  |
| [FileValidator](./FileValidator.md) | class | Validates an attribute holding an {@see UploadedFile}, a list of them, or a local file path (string): |
| [FilterValidator](./FilterValidator.md) | class | Transforms the attribute value in place (never adds an error): |
| [ImageValidator](./ImageValidator.md) | class | File validator that also checks the image dimensions via `getimagesize()` (no GD required — plain PNG/JPEG/GIF/WebP headers are recognised): |
| [InValidator](./InValidator.md) | class |  |
| [InlineValidator](./InlineValidator.md) | class | Validator implemented by a callable or a model method `validateXxx()` |
| [IntegerValidator](./IntegerValidator.md) | class |  |
| [IpValidator](./IpValidator.md) | class |  |
| [MatchValidator](./MatchValidator.md) | class |  |
| [NumberValidator](./NumberValidator.md) | class |  |
| [RangeValidator](./RangeValidator.md) | class |  |
| [RequiredValidator](./RequiredValidator.md) | class |  |
| [SafeValidator](./SafeValidator.md) | class | Values marked safe only; never fails |
| [StringValidator](./StringValidator.md) | class |  |
| [TimeValidator](./TimeValidator.md) | class |  |
| [TrimValidator](./TrimValidator.md) | class |  |
| [UniqueValidator](./UniqueValidator.md) | class |  |
| [UrlValidator](./UrlValidator.md) | class |  |
| [ValidatesModel](./ValidatesModel.md) | interface | What a model must expose for validators: attribute access and error collection. Both FormModel and ActiveRecord satisfy this through ValidatableTrait |
| [Validator](./Validator.md) | abstract class | Base class for validators. One instance per rules() entry; may validate several attributes |
| [ValidatorFactory](./ValidatorFactory.md) | class | Creates validators from Yii2-style rules() entries: |

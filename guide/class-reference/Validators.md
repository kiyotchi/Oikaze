# Oikaze\Validators

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [BooleanValidator](./Validators/BooleanValidator.md) | class |  |
| [CaptchaValidator](./Validators/CaptchaValidator.md) | class | Validates the attribute against the CAPTCHA code rendered by {@see \Oikaze\Web\Captcha::svg()}: |
| [CompareValidator](./Validators/CompareValidator.md) | class |  |
| [DateValidator](./Validators/DateValidator.md) | class | Format-based date/time validator (M26). The factory keys 'date', 'datetime' and 'time' map to the specialised subclasses (default 'type' differs) |
| [DatetimeValidator](./Validators/DatetimeValidator.md) | class |  |
| [DefaultValueValidator](./Validators/DefaultValueValidator.md) | class |  |
| [EachValidator](./Validators/EachValidator.md) | class | Validates each element of an array attribute with a sub-rule: |
| [EmailValidator](./Validators/EmailValidator.md) | class |  |
| [ExistValidator](./Validators/ExistValidator.md) | class |  |
| [FileValidator](./Validators/FileValidator.md) | class | Validates an attribute holding an {@see UploadedFile}, a list of them, or a local file path (string): |
| [FilterValidator](./Validators/FilterValidator.md) | class | Transforms the attribute value in place (never adds an error): |
| [ImageValidator](./Validators/ImageValidator.md) | class | File validator that also checks the image dimensions via `getimagesize()` (no GD required — plain PNG/JPEG/GIF/WebP headers are recognised): |
| [InValidator](./Validators/InValidator.md) | class |  |
| [InlineValidator](./Validators/InlineValidator.md) | class | Validator implemented by a callable or a model method `validateXxx()` |
| [IntegerValidator](./Validators/IntegerValidator.md) | class |  |
| [IpValidator](./Validators/IpValidator.md) | class |  |
| [MatchValidator](./Validators/MatchValidator.md) | class |  |
| [NumberValidator](./Validators/NumberValidator.md) | class |  |
| [RangeValidator](./Validators/RangeValidator.md) | class |  |
| [RequiredValidator](./Validators/RequiredValidator.md) | class |  |
| [SafeValidator](./Validators/SafeValidator.md) | class | Values marked safe only; never fails |
| [StringValidator](./Validators/StringValidator.md) | class |  |
| [TimeValidator](./Validators/TimeValidator.md) | class |  |
| [TrimValidator](./Validators/TrimValidator.md) | class |  |
| [UniqueValidator](./Validators/UniqueValidator.md) | class |  |
| [UrlValidator](./Validators/UrlValidator.md) | class |  |
| [ValidatesModel](./Validators/ValidatesModel.md) | interface | What a model must expose for validators: attribute access and error collection. Both FormModel and ActiveRecord satisfy this through ValidatableTrait |
| [Validator](./Validators/Validator.md) | abstract class | Base class for validators. One instance per rules() entry; may validate several attributes |
| [ValidatorFactory](./Validators/ValidatorFactory.md) | class | Creates validators from Yii2-style rules() entries: |

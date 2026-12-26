# Oikaze\Validators

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| BooleanValidator | class |  |
| CaptchaValidator | class | Validates the attribute against the CAPTCHA code rendered by {@see \Oikaze\Web\Captcha::svg()}: |
| CompareValidator | class |  |
| DateValidator | class | Format-based date/time validator (M26). The factory keys 'date', 'datetime' and 'time' map to the specialised subclasses (default 'type' differs) |
| DatetimeValidator | class |  |
| DefaultValueValidator | class |  |
| EachValidator | class | Validates each element of an array attribute with a sub-rule: |
| EmailValidator | class |  |
| ExistValidator | class |  |
| FileValidator | class | Validates an attribute holding an {@see UploadedFile}, a list of them, or a local file path (string): |
| FilterValidator | class | Transforms the attribute value in place (never adds an error): |
| ImageValidator | class | File validator that also checks the image dimensions via `getimagesize()` (no GD required — plain PNG/JPEG/GIF/WebP headers are recognised): |
| InValidator | class |  |
| InlineValidator | class | Validator implemented by a callable or a model method `validateXxx()` |
| IntegerValidator | class |  |
| IpValidator | class |  |
| MatchValidator | class |  |
| NumberValidator | class |  |
| RangeValidator | class |  |
| RequiredValidator | class |  |
| SafeValidator | class | Values marked safe only; never fails |
| StringValidator | class |  |
| TimeValidator | class |  |
| TrimValidator | class |  |
| UniqueValidator | class |  |
| UrlValidator | class |  |
| ValidatesModel | interface | What a model must expose for validators: attribute access and error collection. Both FormModel and ActiveRecord satisfy this through ValidatableTrait |
| Validator | abstract class | Base class for validators. One instance per rules() entry; may validate several attributes |
| ValidatorFactory | class | Creates validators from Yii2-style rules() entries: |

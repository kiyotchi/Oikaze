# バリデーションとフォーム

## rules を用意
```php
public function rules(): array {
    return [
        [['name', 'email'], 'required'],
        ['email', 'email'],
        ['name', 'string', 'min' => 2, 'max' => 100],
        ['status', 'in', 'range' => ['draft', 'published']],
        ['status', 'date', 'format' => 'Y-m-d'],   // M29/M26: date/url/ip/file/image/exist/filter/in/captcha
        ['field', 'string', 'when' => fn ($m) => $m->other !== '', 'min' => 2],  // 条件付きルール
    ];
}
```
FormModel(`Oikaze\Base\FormModel`)は public typed property + rules() を使うフォーム DTO。
`when` はコールバックが false を返す属性をスキップ。

## Ajax 検証(M16)
```php
if (AjaxValidation::requested($request)) { return $this->asJson(AjaxValidation::errorsArray($model)); }
```
クライアント側 JS は同梱(FormAjax)。`ActiveForm` が自動連携。

## 関連
クラス: `Validator` 派生一式 / `FormModel` / `AjaxValidation` / `UploadedFile`(M23)。

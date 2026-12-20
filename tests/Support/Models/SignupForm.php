<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Base\FormModel;
use Oikaze\Validators\StringValidator;

final class SignupForm extends FormModel
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public ?string $passwordConfirm = null;

    public function rules(): array
    {
        return [
            [['name', 'email', 'password'], 'required'],
            ['name', 'string', 'max' => 100],
            ['email', 'email'],
            ['password', 'string', 'min' => 8],
            ['passwordConfirm', 'safe'],
            [['password', 'passwordConfirm'], 'validatePasswordMatch'],
        ];
    }

    public function validatePasswordMatch(object $model, string $attribute, array $params): void
    {
        if ($model->password !== $model->passwordConfirm) {
            $model->addError('passwordConfirm', 'パスワードが一致しません。');
        }
    }

    public function attributeLabels(): array
    {
        return ['name' => 'お名前', 'email' => 'メールアドレス', 'password' => 'パスワード'];
    }
}

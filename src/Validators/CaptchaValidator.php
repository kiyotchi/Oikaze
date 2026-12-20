<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Web\Captcha;

/**
 * Validates the attribute against the CAPTCHA code rendered by
 * {@see \Oikaze\Web\Captcha::svg()}:
 *
 *   // view: <?= \Oikaze\Web\Captcha::svg() ?> + $form->field($model, 'captcha')->textInput()
 *   ['captcha', 'captcha'],
 *   ['captcha', 'captcha', 'caseSensitive' => true, 'key' => 'signup'],
 */
final class CaptchaValidator extends Validator
{
    public bool $caseSensitive = false;

    /** session key shared with Captcha::svg() (default when rendering without arguments) */
    public string $key = 'default';

    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'captcha'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        return Captcha::verify((string) $value, $this->key, $this->caseSensitive)
            ? null
            : $this->message;
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;

/**
 * Yii2-style ActiveForm widget (M24).
 *
 *   <?php $form = ActiveForm::begin('/messages/create', ['csrf' => $csrf]); ?>
 *   <?= $form->field($item, 'author')->textInput() ?>
 *   <?= Html::button('保存') ?>
 *   <?= ActiveForm::end() ?>
 *
 * begin() echoes the opening <form> tag (with CSRF field, data-oikaze-form by
 * default) and returns the widget; end() returns the closing </form> plus the
 * FormAjax script when ajax is enabled.
 */
final class ActiveForm
{
    /** @var list<self> */
    private static array $stack = [];

    /**
     * @param array<string, mixed> $options
     */
    private function __construct(
        public readonly string $action = '',
        private readonly array $options = [],
    ) {
    }

    /**
     * Opens a form and echoes its opening tag.
     *
     * Options: csrf (token), ajax (bool, default true → data-oikaze-form + FormAjax script),
     * method (default post), plus any HTML attributes (class, id, enctype, ...).
     *
     * @param array<string, mixed> $options
     */
    public static function begin(string $action = '', array $options = []): self
    {
        $form = new self($action, $options);
        self::$stack[] = $form;
        echo $form->openTag();

        return $form;
    }

    /**
     * Closes the current form (returns closing tag + FormAjax script when ajax).
     */
    public static function end(): string
    {
        $form = array_pop(self::$stack);
        if ($form === null) {
            throw new \RuntimeException('No active ActiveForm::begin() to end.');
        }

        return $form->closeTag();
    }

    public function field(object $model, string $attribute): ActiveField
    {
        return new ActiveField($this, $model, $attribute);
    }

    /**
     * Opening <form> tag + hidden CSRF field.
     */
    public function openTag(): string
    {
        $options = $this->options;
        $csrf = (string) ($options['csrf'] ?? '');
        $ajax = (bool) ($options['ajax'] ?? true);
        $method = strtoupper((string) ($options['method'] ?? 'POST'));
        unset($options['csrf'], $options['ajax'], $options['method']);

        $attributes = ['method' => strtolower($method)];
        if ($this->action !== '') {
            $attributes['action'] = $this->action;
        }
        if ($ajax) {
            $attributes['data-oikaze-form'] = true;
        }
        foreach ($options as $name => $value) {
            $attributes[$name] = $value;
        }

        $html = '<form' . Html::attributes($attributes) . ">\n";
        if ($method !== 'GET') {
            $html .= '    ' . Html::csrfField($csrf) . "\n";
        }

        return $html;
    }

    public function closeTag(): string
    {
        $html = "</form>\n";
        if ((bool) ($this->options['ajax'] ?? true)) {
            $html .= FormAjax::script();
        }

        return $html;
    }
}

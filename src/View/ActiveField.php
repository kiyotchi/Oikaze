<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;

/**
 * Field builder returned by {@see ActiveForm::field()} (M24).
 *
 * Methods configure the field and return $this; echoing / (string) casting
 * renders the wrapper <div> with label, input, validation error (data-error
 * node for FormAjax) and optional hint.
 *
 *   <?= $form->field($item, 'title')->label('Title')->textInput() ?>
 *   <?= $form->field($item, 'body')->textarea(['rows' => 5])->hint('...') ?>
 */
final class ActiveField
{
    private const INPUT_CLASS = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500';
    private const LABEL_CLASS = 'block text-sm font-medium text-slate-700 mb-1';
    private const HINT_CLASS = 'text-xs text-slate-500 mt-1';

    private ?string $labelText = null;

    /** @var array<string, string|int|bool|null> */
    private array $labelOptions = [];

    private ?string $hintText = null;

    /** @var array<string, string|int|bool|null> */
    private array $hintOptions = [];

    private string $inputHtml = '';

    public function __construct(
        private readonly ActiveForm $form,
        private readonly object $model,
        private readonly string $attribute,
    ) {
    }

    /**
     * @param array<string, string|int|bool|null> $options
     */
    public function label(?string $text = null, array $options = []): static
    {
        if ($text !== null) {
            $this->labelText = $text;
        }
        /** @var array<string, string|int|bool|null> $options */
        $this->labelOptions = $options;

        return $this;
    }

    /**
     * @param array<string, string|int|bool|null> $options
     */
    public function hint(string $text, array $options = []): static
    {
        $this->hintText = $text;
        $this->hintOptions = $options;

        return $this;
    }

    /**
     * @param array<string, mixed> $options includes optional 'type' override
     */
    public function textInput(array $options = []): static
    {
        $type = is_string($options['type'] ?? null) ? $options['type'] : 'text';
        unset($options['type']);
        /** @var array<string, string|int|bool|null> $options */
        $this->inputHtml = $this->buildInput($type, $options, (string) ($this->value() ?? ''));

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function passwordInput(array $options = []): static
    {
        $value = isset($options['value']) && is_scalar($options['value']) ? (string) $options['value'] : '';
        unset($options['value']);
        /** @var array<string, string|int|bool|null> $options */
        $this->inputHtml = $this->buildInput('password', $options, $value);

        return $this;
    }

    /**
     * @param array<string, string|int|bool|null> $options
     */
    public function textarea(array $options = []): static
    {
        $attributeOptions = ['id' => $this->attribute, 'rows' => 4, 'class' => self::INPUT_CLASS];
        foreach ($this->modelClientAttributes() as $name => $value) {
            $attributeOptions[$name] = $value;
        }
        foreach ($options as $name => $value) {
            $attributeOptions[$name] = $value;
        }
        $this->inputHtml = Html::textarea($this->attribute, (string) ($this->value() ?? ''), $attributeOptions);

        return $this;
    }

    /**
     * @param array<int|string, string> $items value => label
     * @param array<string, string|int|bool|null> $options
     */
    public function dropDownList(array $items, array $options = []): static
    {
        $prompt = $options['prompt'] ?? null;
        unset($options['prompt']);
        if (is_string($prompt)) {
            $items = ['' => $prompt] + $items;
        }
        $value = $this->value();
        $selected = is_array($value)
            ? array_map(static fn (mixed $v): string => (string) $v, $value)
            : ($value === null ? [] : [(string) $value]);

        $attributeOptions = ['id' => $this->attribute, 'class' => self::INPUT_CLASS];
        foreach ($options as $name => $v) {
            $attributeOptions[$name] = $v;
        }
        $this->inputHtml = Html::select($this->attribute, $items, $selected, $attributeOptions);

        return $this;
    }

    /**
     * @param array<string, mixed> $options supports 'uncheck' => false to omit the hidden 0 input
     */
    public function checkbox(array $options = []): static
    {
        $uncheck = (bool) ($options['uncheck'] ?? true);
        unset($options['uncheck']);
        $value = $this->value();
        $checked = is_bool($value)
            ? $value
            : in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);

        $attributeOptions = ['id' => $this->attribute];
        foreach ($options as $name => $v) {
            $attributeOptions[$name] = $v;
        }
        if (is_array($attributeOptions)) {
            /** @var array<string, string|int|bool|null> $attributeOptions */
            $html = '';
            if ($uncheck) {
                $html .= Html::input('hidden', $this->attribute, '0');
            }
            $html .= Html::input('checkbox', $this->attribute, '1', ['checked' => $checked] + $attributeOptions);
            $this->inputHtml = $html;
        }

        return $this;
    }

    /**
     * Customises the error element options (the node itself is rendered via
     * Html::firstError with data-error="<attribute>").
     *
     * @param array<string, string|int|bool|null> $options
     */
    public function error(array $options = []): static
    {
        return $this;
    }

    public function render(): string
    {
        $label = $this->labelText ?? $this->labelFromModel();
        $labelHtml = Html::label(
            $label,
            $this->attribute,
            $this->labelOptions + ['class' => self::LABEL_CLASS],
        );
        $errorHtml = Html::firstError($this->model, $this->attribute);
        $hintHtml = $this->hintText !== null
            ? Html::tag('p', Html::encode($this->hintText), $this->hintOptions + ['class' => self::HINT_CLASS])
            : '';

        return '<div>' . "\n"
            . '    ' . $labelHtml . "\n"
            . '    ' . $this->inputHtml . "\n"
            . ($errorHtml !== '' ? '    ' . $errorHtml . "\n" : '')
            . ($hintHtml !== '' ? '    ' . $hintHtml . "\n" : '')
            . '</div>' . "\n";
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * @param array<string, string|int|bool|null> $options
     */
    private function buildInput(string $type, array $options, string $value): string
    {
        $attributeOptions = ['id' => $this->attribute, 'class' => self::INPUT_CLASS];
        foreach ($this->modelClientAttributes() as $name => $optionValue) {
            $attributeOptions[$name] = $optionValue;
        }
        foreach ($options as $name => $v) {
            $attributeOptions[$name] = $v;
        }

        return Html::input($type, $this->attribute, $value, $attributeOptions);
    }

    /**
     * HTML5 validation attributes derived from the model rules (M26); values
     * outside the HTML attribute type map are ignored.
     *
     * @return array<string, string|int|bool|null>
     */
    private function modelClientAttributes(): array
    {
        if (!method_exists($this->model, 'clientAttributes')) {
            return [];
        }

        $attributes = [];
        foreach ($this->model->clientAttributes($this->attribute) as $name => $value) {
            if (is_string($value) || is_int($value) || is_bool($value) || $value === null) {
                $attributes[$name] = $value;
            }
        }

        return $attributes;
    }

    private function value(): mixed
    {
        if (method_exists($this->model, 'getAttributeValue')) {
            return $this->model->getAttributeValue($this->attribute);
        }
        if (property_exists($this->model, $this->attribute)) {
            return $this->model->{$this->attribute};
        }

        return null;
    }

    private function labelFromModel(): string
    {
        if (method_exists($this->model, 'getAttributeLabel')) {
            return (string) $this->model->getAttributeLabel($this->attribute);
        }

        return $this->attribute;
    }
}

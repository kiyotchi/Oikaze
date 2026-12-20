<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;

/**
 * Renders key/value details for a model or array (M24).
 *
 *   <?= DetailView::widget([
 *       'model' => $item,
 *       'attributes' => [
 *           'id',
 *           'created_at' => ['format' => 'datetime'],
 *           ['attribute' => 'status', 'label' => 'State', 'format' => 'boolean'],
 *           ['label' => 'Summary', 'value' => fn ($m) => mb_substr((string) $m->body, 0, 40)],
 *       ],
 *   ]) ?>
 */
final class DetailView
{
    /**
     * @param array<string, mixed> $config model (object|array|null), attributes, options
     */
    public static function widget(array $config): string
    {
        $model = $config['model'] ?? null;
        $attributes = is_array($config['attributes'] ?? null) ? $config['attributes'] : [];
        $options = is_array($config['options'] ?? null) ? $config['options'] : [];

        $class = is_string($options['class'] ?? null)
            ? $options['class']
            : 'bg-white rounded-xl border border-slate-200 p-6 mb-6 space-y-3';
        $rowClass = is_string($options['rowClass'] ?? null)
            ? $options['rowClass']
            : 'py-2 border-b border-slate-100 last:border-0';

        $html = '<dl class="' . Html::encode($class) . '">' . "\n";
        foreach ($attributes as $key => $spec) {
            $attribute = null;
            $label = null;
            $value = null;
            $format = null;

            if (is_int($key)) {
                if (is_string($spec)) {
                    $attribute = $spec;
                } elseif (is_array($spec)) {
                    $attribute = isset($spec['attribute']) && is_string($spec['attribute']) ? $spec['attribute'] : null;
                    $label = isset($spec['label']) && is_string($spec['label']) ? $spec['label'] : null;
                    $format = $spec['format'] ?? null;
                    if (array_key_exists('value', $spec)) {
                        $value = is_callable($spec['value']) ? $spec['value']($model) : $spec['value'];
                    }
                }
            } else {
                $attribute = (string) $key;
                if (is_callable($spec)) {
                    $value = $spec($model);
                } elseif (is_array($spec)) {
                    $label = isset($spec['label']) && is_string($spec['label']) ? $spec['label'] : null;
                    $format = $spec['format'] ?? null;
                    if (array_key_exists('value', $spec)) {
                        $value = is_callable($spec['value']) ? $spec['value']($model) : $spec['value'];
                    }
                }
            }

            if ($attribute === null && $value === null) {
                continue;
            }
            if ($value === null && $attribute !== null) {
                $value = self::attributeValue($model, $attribute);
            }
            if ($label === null) {
                $label = $attribute !== null ? self::attributeLabel($model, $attribute) : '';
            }

            $display = self::formatValue($value, $format, $model);
            $html .= '    <div class="' . Html::encode($rowClass) . '">'
                . '<dt class="text-xs text-slate-400">' . Html::encode($label) . '</dt>'
                . '<dd class="text-sm text-slate-800">' . $display . '</dd>'
                . '</div>' . "\n";
        }

        return $html . "</dl>\n";
    }

    private static function attributeValue(mixed $model, string $attribute): mixed
    {
        if (is_array($model)) {
            return $model[$attribute] ?? null;
        }
        if (is_object($model)) {
            if (method_exists($model, 'getAttributeValue')) {
                return $model->getAttributeValue($attribute);
            }
            if (property_exists($model, $attribute)) {
                return $model->{$attribute};
            }
        }

        return null;
    }

    private static function attributeLabel(mixed $model, string $attribute): string
    {
        if (is_object($model) && method_exists($model, 'getAttributeLabel')) {
            return (string) $model->getAttributeLabel($attribute);
        }

        return $attribute;
    }

    private static function formatValue(mixed $value, mixed $format, mixed $model): string
    {
        if (is_callable($format)) {
            $formatted = $format($value, $model);

            return Html::encode((string) $formatted);
        }

        if ($value === null) {
            return '';
        }

        if ($format === 'raw' || $format === 'html') {
            return (string) $value;
        }

        if ($format === 'boolean') {
            $truthy = is_bool($value) ? $value : in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);

            return Html::encode(\Oikaze\Base\I18N::translate('app', $truthy ? 'crud.yes' : 'crud.no'));
        }

        if ($format === 'datetime') {
            if ($value instanceof \DateTimeInterface) {
                return Html::encode($value->format('Y-m-d H:i:s'));
            }
            if (is_int($value)) {
                return Html::encode(date('Y-m-d H:i:s', $value));
            }
        }

        return Html::encode(is_scalar($value) || $value instanceof \Stringable ? (string) $value : '');
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;

/**
 * Breadcrumb navigation widget (M24).
 *
 *   <?= Breadcrumbs::widget([
 *       'Home' => '/',
 *       'Posts' => '/post',
 *       'Detail' => null,          // null/omitted = current page
 *   ]) ?>
 *
 * Also accepts a list of [label, url|null] pairs.
 */
final class Breadcrumbs
{
    /**
     * @param array<int|string, mixed> $links
     * @param array<string, mixed> $options separator, class, itemClass
     */
    public static function widget(array $links, array $options = []): string
    {
        $separator = is_string($options['separator'] ?? null) ? $options['separator'] : '/';
        $class = is_string($options['class'] ?? null)
            ? $options['class']
            : 'flex flex-wrap items-center gap-1 text-sm text-slate-500 mb-4';

        $items = [];
        foreach ($links as $key => $value) {
            if (is_int($key)) {
                if (is_array($value)) {
                    $label = isset($value[0]) && is_string($value[0]) ? $value[0] : (is_string($value['label'] ?? null) ? $value['label'] : '');
                    $url = isset($value[1]) && is_string($value[1]) ? $value[1] : (is_string($value['url'] ?? null) ? $value['url'] : null);
                    $items[] = [$label, $url];
                } elseif (is_string($value)) {
                    $items[] = [$value, null];
                }
            } else {
                $items[] = [(string) $key, is_string($value) ? $value : null];
            }
        }

        $html = '<nav aria-label="breadcrumb"><ol class="' . Html::encode($class) . '">' . "\n";
        $lastIndex = \count($items) - 1;
        foreach ($items as $index => [$label, $url]) {
            $html .= '<li class="inline-flex items-center">';
            if ($url !== null && $url !== '' && $index !== $lastIndex) {
                $html .= Html::a(Html::encode($label), $url, ['class' => 'hover:text-sky-700']);
            } else {
                $html .= '<span class="text-slate-700" aria-current="page">' . Html::encode($label) . '</span>';
            }
            if ($index !== $lastIndex) {
                $html .= '<span class="mx-1.5 text-slate-300">' . Html::encode($separator) . '</span>';
            }
            $html .= '</li>' . "\n";
        }

        return $html . "</ol></nav>\n";
    }
}

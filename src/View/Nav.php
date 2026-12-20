<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;

/**
 * Simple navigation link list widget (M24).
 *
 *   <?= Nav::widget([
 *       'Home' => '/',
 *       'Messages' => '/messages',
 *       'About' => ['url' => '/site/about', 'active' => true],
 *   ], ['active' => '/messages']) ?>
 */
final class Nav
{
    /**
     * @param array<int|string, mixed> $items label => url or ['label' => ..., 'url' => ..., 'active' => bool]
     * @param array<string, mixed> $options class, linkClass, activeClass, active (current url)
     */
    public static function widget(array $items, array $options = []): string
    {
        $class = is_string($options['class'] ?? null) ? $options['class'] : 'flex flex-wrap gap-4 text-sm';
        $linkClass = is_string($options['linkClass'] ?? null) ? $options['linkClass'] : 'text-slate-600 hover:text-sky-700';
        $activeClass = is_string($options['activeClass'] ?? null) ? $options['activeClass'] : 'font-semibold text-sky-700';
        $currentUrl = is_string($options['active'] ?? null) ? $options['active'] : null;

        $entries = [];
        foreach ($items as $key => $value) {
            if (is_int($key)) {
                if (is_array($value)) {
                    $label = is_string($value['label'] ?? null) ? $value['label'] : '';
                    $url = is_string($value['url'] ?? null) ? $value['url'] : '';
                    $active = (bool) ($value['active'] ?? ($currentUrl !== null && $url === $currentUrl));
                    $entries[] = [$label, $url, $active];
                } elseif (is_string($value)) {
                    $entries[] = [$value, '', $currentUrl === $value];
                }
            } else {
                $label = (string) $key;
                if (is_array($value)) {
                    $url = is_string($value['url'] ?? null) ? $value['url'] : '';
                    $active = (bool) ($value['active'] ?? ($currentUrl !== null && $url === $currentUrl));
                    $entries[] = [$label, $url, $active];
                } else {
                    $url = is_string($value) ? $value : '';
                    $entries[] = [$label, $url, $currentUrl !== null && $url === $currentUrl];
                }
            }
        }

        $html = '<nav class="' . Html::encode($class) . '">' . "\n";
        foreach ($entries as [$label, $url, $active]) {
            $attrs = ['class' => $active ? $activeClass : $linkClass];
            if ($active) {
                $attrs['aria-current'] = 'page';
            }
            $html .= '    ' . Html::a(Html::encode($label), $url === '' ? '#' : $url, $attrs) . "\n";
        }

        return $html . "</nav>\n";
    }
}

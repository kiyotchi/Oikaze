<?php

declare(strict_types=1);

namespace Oikaze\View;

use Oikaze\Web\Html;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Minimal PJAX helpers (M24): request detection + container markup.
 *
 * Controllers can use `Pjax::isPjax($request)` to render without the layout
 * (e.g. via `Controller::renderAjax()`).
 */
final class Pjax
{
    public static function isPjax(ServerRequestInterface $request): bool
    {
        $header = trim($request->getHeaderLine('X-PJAX'));

        return $header !== '' && !in_array(strtolower($header), ['0', 'false'], true);
    }

    /**
     * @param array<string, mixed> $options extra HTML attributes (class, ...)
     */
    public static function begin(string $id, array $options = []): string
    {
        $attributes = ['id' => $id, 'data-pjax' => true];
        foreach ($options as $name => $value) {
            $attributes[$name] = $value;
        }

        return '<div' . Html::attributes($attributes) . ">\n";
    }

    public static function end(): string
    {
        return "</div>\n";
    }

    /**
     * Wraps rendered content in a PJAX container.
     *
     * @param array<string, mixed> $options
     */
    public static function render(string $id, string $content, array $options = []): string
    {
        return self::begin($id, $options) . $content . self::end();
    }
}

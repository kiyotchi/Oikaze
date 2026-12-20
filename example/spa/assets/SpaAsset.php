<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace SpaDemo\assets;

use Oikaze\Assets\AssetBundle;

/**
 * Publishes the vanilla SPA entry modules. Loaded order in the shell:
 * runtime → pages → app (pages register window.OikazeSpaPages first).
 */
final class SpaAsset extends AssetBundle
{
    public string $basePath = __DIR__;

    public array $js = [
        '../resources/js/pages/home.js',
        '../resources/js/pages/item.js',
        '../resources/js/pages/not-found.js',
        '../resources/js/app.js',
    ];

    public ?string $tailwindEntry = 'css/spa.css';
}

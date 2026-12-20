<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%\assets;

use Oikaze\Assets\AssetBundle;

/**
 * Publishes the vanilla SPA entry modules (no build step). Loaded order in
 * the shell: runtime → pages → app (the entry reads window.OikazeSpaPages).
 */
final class SpaAsset extends AssetBundle
{
    public string $basePath = __DIR__;

    public array $js = [
        '../resources/js/pages/home.js',
        '../resources/js/pages/about.js',
        '../resources/js/pages/not-found.js',
        '../resources/js/app.js',
    ];

    public ?string $tailwindEntry = 'css/spa.css';
}

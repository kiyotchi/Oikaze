<?php

declare(strict_types=1);

namespace Oikaze\Assets;

/**
 * Declares the CSS/JS of a feature. Bundles may depend on other bundles.
 * CSS entries listed in $tailwindEntry are compiled with the Tailwind CLI.
 */
abstract class AssetBundle
{
    /** absolute (or view-relative) path of the bundle's source directory */
    public string $basePath = '';

    /** @var list<string> CSS source files relative to basePath */
    public array $css = [];

    /** @var list<string> JS source files relative to basePath */
    public array $js = [];

    /** @var list<class-string<AssetBundle>> */
    public array $depends = [];

    /** Tailwind entry file relative to basePath; null = no Tailwind build */
    public ?string $tailwindEntry = null;

    /**
     * Directories Tailwind should scan. Paths are relative to basePath
     * (may traverse with ../). Empty = rely on the entry file's own
     * @source directives.
     *
     * @var list<string>
     */
    public array $sourceDirs = [];

    public function init(): void
    {
    }
}

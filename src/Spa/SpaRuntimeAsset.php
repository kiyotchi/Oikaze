<?php

declare(strict_types=1);

namespace Oikaze\Spa;

use Oikaze\Assets\AssetBundle;

/**
 * Publishes the built-in SPA runtime JS through AssetManager (content-hash
 * caching). The runtime itself (`oikaze-spa.js`) is a dependency-free ES
 * module; M33 extends it with the router / API client / store.
 */
final class SpaRuntimeAsset extends AssetBundle
{
    public string $basePath = __DIR__ . '/../../assets/spa';

    public array $js = ['oikaze-spa.js'];
}

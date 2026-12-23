<?php

declare(strict_types=1);

namespace Example\assets;

use Oikaze\Assets\AssetBundle;

final class AppAsset extends AssetBundle
{
    public string $basePath = __DIR__ . '/../assets';

    public ?string $tailwindEntry = 'css/app.css';

    public array $sourceDirs = ['../controllers', '../views', '../models', '../../src/Web', '../../src/View'];

    public array $js = [];
}

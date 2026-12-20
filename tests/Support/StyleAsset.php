<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

use Oikaze\Assets\AssetBundle;

final class StyleAsset extends AssetBundle
{
    public string $basePath;

    public array $css = ['style.css'];

    public function __construct()
    {
        $this->basePath = __DIR__ . '/asset-fixture';
    }
}

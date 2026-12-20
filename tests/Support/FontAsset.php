<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

use Oikaze\Assets\AssetBundle;

final class FontAsset extends AssetBundle
{
    public string $basePath;

    public array $js = ['app.js'];

    public array $depends = [StyleAsset::class];

    public function __construct()
    {
        $this->basePath = __DIR__ . '/asset-fixture';
    }
}

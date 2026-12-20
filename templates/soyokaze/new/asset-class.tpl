<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%\assets;

use Oikaze\Assets\AssetBundle;

final class AppAsset extends AssetBundle
{
    public string $basePath = __DIR__;

    public ?string $tailwindEntry = 'css/app.css';

    /** @var list<string> */
    public array $sourceDirs = ['../controllers', '../views'];

    public array $js = [];
}

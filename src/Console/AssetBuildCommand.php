<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Assets\AssetBundle;
use Oikaze\Assets\AssetManager;

/** `asset/build`: compiles asset bundles (incl. Tailwind) without serving. */
final class AssetBuildCommand extends Command
{
    public function name(): string
    {
        return 'asset/build';
    }

    public function describe(): string
    {
        return 'Compile asset bundles (`--bundle=Example\\assets\\AppAsset --out=runtime/assets --prefix=/assets/`)';
    }

    public function run(array $args = []): int
    {
        $bundleClass = $this->optValue($args, 'bundle');
        if ($bundleClass === null || !class_exists($bundleClass)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'assetBundleRequired') . "\n");

            return 2;
        }
        if (!is_subclass_of($bundleClass, AssetBundle::class)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'assetNotBundle', ['class' => $bundleClass, 'parent' => AssetBundle::class]) . "\n");

            return 2;
        }

        $out = $this->optValue($args, 'out', 'runtime/assets') ?? 'runtime/assets';
        $prefix = $this->optValue($args, 'prefix', '/assets/') ?? '/assets/';

        $manager = new AssetManager($out, $prefix);
        [$css, $js] = $manager->ensure([$bundleClass]);

        foreach ($css as $url) {
            echo "CSS  $url\n";
        }
        foreach ($js as $url) {
            echo "JS   $url\n";
        }

        return 0;
    }
}

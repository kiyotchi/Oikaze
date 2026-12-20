<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules;

use Oikaze\Base\Module;

class ShopModule extends Module
{
    public string $controllerNamespace = 'Oikaze\\Tests\\Support\\Modules\\Shop\\Controllers';

    public ?string $layout = null;
}

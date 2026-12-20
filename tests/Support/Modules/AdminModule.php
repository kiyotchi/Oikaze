<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Modules;

use Oikaze\Base\Module;

class AdminModule extends Module
{
    public string $controllerNamespace = 'Oikaze\\Tests\\Support\\Modules\\Admin\\Controllers';

    public ?string $layout = 'admin';

    public bool $initialized = false;

    public function init(): void
    {
        $this->initialized = true;
    }
}

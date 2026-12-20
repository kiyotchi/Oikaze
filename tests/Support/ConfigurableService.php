<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

final class ConfigurableService extends \Oikaze\Base\Component
{
    public int $level = 0;

    private ?string $storedName = null;

    public function setName(string $name): void
    {
        $this->storedName = $name;
    }

    public function getName(): string
    {
        return (string) $this->storedName;
    }
}

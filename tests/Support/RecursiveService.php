<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

final class RecursiveService
{
    public function __construct(private readonly ?RecursiveService $parent = null)
    {
    }
}

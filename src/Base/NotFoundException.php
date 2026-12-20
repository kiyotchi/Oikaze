<?php

declare(strict_types=1);

namespace Oikaze\Base;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * Thrown when a route or container entry cannot be found (maps to HTTP 404).
 */
class NotFoundException extends Exception implements NotFoundExceptionInterface, ContainerExceptionInterface
{
}

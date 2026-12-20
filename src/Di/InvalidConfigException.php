<?php

declare(strict_types=1);

namespace Oikaze\Di;

use Oikaze\Base\Exception;
use Oikaze\Base\UnknownPropertyException;

/**
 * Thrown when a definition or requested class cannot be resolved.
 */
class InvalidConfigException extends Exception
{
}

<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Exception;
use Oikaze\Base\NotFoundException;

/**
 * Thrown when a table or column cannot be found in the schema.
 */
class SchemaNotFoundException extends NotFoundException
{
}

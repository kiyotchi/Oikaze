<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Exception;

/**
 * Optimistic locking (M27) throws this when a concurrent update already
 * bumped the version column of the record being updated.
 */
final class StaleObjectException extends Exception
{
}

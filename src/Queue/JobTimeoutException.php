<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Base\Exception;

/**
 * When a job exceeded its time budget.
 */
final class JobTimeoutException extends Exception
{
}

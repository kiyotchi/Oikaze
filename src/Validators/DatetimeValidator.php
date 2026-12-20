<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class DatetimeValidator extends DateValidator
{
    /** @var 'datetime' */
    public string $type = 'datetime';
}

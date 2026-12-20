<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class TimeValidator extends DateValidator
{
    /** @var 'time' */
    public string $type = 'time';
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

final class UserService
{
    public function __construct(private readonly Database $database)
    {
    }

    public function db(): Database
    {
        return $this->database;
    }
}

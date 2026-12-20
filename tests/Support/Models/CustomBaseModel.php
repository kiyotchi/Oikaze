<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

/**
 * Test fixture for M14 `--base-class`: a non-final base ActiveRecord that
 * generated models can extend.
 */
abstract class CustomBaseModel extends \Oikaze\Db\ActiveRecord
{
    public function marker(): string
    {
        return 'custom-base';
    }
}

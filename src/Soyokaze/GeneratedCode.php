<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

/**
 * Templates carry a generation marker so that files can be overwritten later on.
 */
trait GeneratedCode
{
    protected static function header(): string
    {
        return "<?php\n// @generated Oikaze — safe to regenerate\n";
    }
}

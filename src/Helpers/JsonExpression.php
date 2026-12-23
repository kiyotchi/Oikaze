<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Wraps a raw PHP value to be injected into JSON output as-is (M64).
 *
 *   Json::encode(['data' => new JsonExpression(['raw' => true])]);
 *   // {"data":{"raw":true}}
 */
final class JsonExpression
{
    /**
     * @param mixed $value the raw value to embed (encoded normally at the point of use)
     */
    public function __construct(private mixed $value)
    {
    }

    /**
     * Returns the raw wrapped value.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }
}

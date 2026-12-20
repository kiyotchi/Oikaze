<?php

declare(strict_types=1);

namespace Oikaze\Web\StaticTemplate;

/**
 * Raised when a static template (public/*.php) is misconfigured or uses the
 * model helper functions outside a valid template context.
 */
final class StaticTemplateException extends \RuntimeException
{
}

<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class MatchValidator extends Validator
{
    public ?string $pattern = null;
    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'match'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if ($this->pattern === null) {
            throw new \Oikaze\Base\InvalidConfigException("The 'match' validator requires a 'pattern' option.");
        }

        return is_string($value) && preg_match($this->pattern, $value) === 1 ? null : $this->message;
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        // HTML5 pattern is a delimiter-free regex; skip non-representable ones
        if ($this->pattern === null
            || !preg_match('/^\/(.*)\/[a-zA-Z]*$/s', $this->pattern, $m)
            || str_contains($m[1], '/')
            || str_contains($m[1], '^')
            || str_contains($m[1], '$')) {
            return [];
        }

        return ['pattern' => $m[1]];
    }
}

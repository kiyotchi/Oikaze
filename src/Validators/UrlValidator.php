<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class UrlValidator extends Validator
{
    /** @var list<string> allowed URL schemes */
    public array $validSchemes = ['http', 'https'];

    /** scheme prepended when the value has none (e.g. 'https') */
    public string $defaultScheme = '';

    /** accepts internationalised (non-ASCII) host names via idn_to_ascii when available */
    public bool $enableIDN = false;

    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'url'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $url = (string) $value;

        if ($this->defaultScheme !== '' && !preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url)) {
            $url = $this->defaultScheme . '://' . $url;
        }

        $parts = \parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return $this->message;
        }

        if (!in_array(strtolower((string) $parts['scheme']), $this->validSchemes, true)) {
            return $this->message;
        }

        if (!$this->isHostValid((string) $parts['host'])) {
            return $this->message;
        }

        return null;
    }

    private function isHostValid(string $host): bool
    {
        // IPv6 literal ([::1]) or plain IPv4 → assume parse_url gave a sane host
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            return filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if ($this->enableIDN && preg_match('/[^\x20-\x7E]/', $host) === 1) {
            $ascii = \idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii === false) {
                return false;
            }
            $host = $ascii;
        }

        $label = '(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)';

        return preg_match('/^(?:xn--)?' . $label . '(?:\.' . $label . ')*\.?$/i', $host) === 1;
    }
}

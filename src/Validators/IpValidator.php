<?php

declare(strict_types=1);

namespace Oikaze\Validators;

final class IpValidator extends Validator
{
    public bool $IPv4 = true;

    public bool $IPv6 = true;

    /**
     * Allowed ranges (CIDR like '10.0.0.0/8', '2000::/16' or plain IPs).
     * Empty = everything (except $notRanges) is allowed.
     *
     * @var list<string>
     */
    public array $ranges = [];

    /** @var list<string> CIDR/IPs always rejected (takes precedence over $ranges) */
    public array $notRanges = [];

    /** allows network addresses ("192.168.0.0/24") as the value itself */
    public bool $network = false;

    public string $message = '';

    protected function defaultMessages(): array
    {
        return ['message' => 'ip'];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        $input = trim((string) $value);

        if (str_contains($input, '/')) {
            if (!$this->network || !$this->isCidr($input)) {
                return $this->message;
            }
            [$ip] = explode('/', $input, 2);
            if ($this->version($ip) === null || $this->isCidr($ip)) {
                return $this->message;
            }
        } else {
            if ($this->version($input) === null) {
                return $this->message;
            }
        }

        if ($this->inAnyRange($input, $this->notRanges)) {
            return $this->message;
        }

        if ($this->ranges !== [] && !$this->inAnyRange($input, $this->ranges)) {
            return $this->message;
        }

        return null;
    }

    /**
     * @return 'ipv4'|'ipv6'|null
     */
    private function version(string $ip): ?string
    {
        $isV4 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        $isV6 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;

        if ($isV4) {
            return $this->IPv4 ? 'ipv4' : null;
        }
        if ($isV6) {
            return $this->IPv6 ? 'ipv6' : null;
        }

        return null;
    }

    private function isCidr(string $input): bool
    {
        if (!str_contains($input, '/')) {
            return false;
        }
        [$ip, $prefix] = explode('/', $input, 2);
        $version = $this->version($ip);
        if ($version === null || !preg_match('/^\d+$/', $prefix)) {
            return false;
        }
        $max = $version === 'ipv4' ? 32 : 128;

        return (int) $prefix <= $max;
    }

    /**
     * @param list<string> $ranges
     */
    private function inAnyRange(string $input, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if ($this->inRange($input, (string) $range)) {
                return true;
            }
        }

        return false;
    }

    private function inRange(string $input, string $range): bool
    {
        if (!str_contains($range, '/')) {
            if (str_contains($input, '/')) {
                [$networkIp] = explode('/', $input, 2);

                return strtolower($networkIp) === strtolower($range);
            }

            return strtolower($input) === strtolower($range);
        }

        $inputIp = str_contains($input, '/') ? explode('/', $input, 2)[0] : $input;
        [$rangeIp, $prefix] = explode('/', $range, 2);
        $inputVersion = $this->version($inputIp);
        $rangeVersion = $this->version($rangeIp);

        if ($inputVersion === null || $rangeVersion === null || $inputVersion !== $rangeVersion) {
            return false;
        }

        $inputBytes = (string) inet_pton($inputIp);
        $rangeBytes = (string) inet_pton($rangeIp);
        $bits = (int) $prefix;

        // compare byte by byte up to the mask
        $fullBytes = intdiv($bits, 8);
        if (substr_compare($inputBytes, $rangeBytes, 0, $fullBytes) !== 0) {
            return false;
        }
        $restBits = $bits % 8;
        if ($restBits === 0) {
            return true;
        }

        $mask = 0xFF << (8 - $restBits) & 0xFF;

        return ((ord($inputBytes[$fullBytes]) ^ ord($rangeBytes[$fullBytes])) & $mask) === 0;
    }
}

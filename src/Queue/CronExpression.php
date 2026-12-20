<?php

declare(strict_types=1);

namespace Oikaze\Queue;

/**
 * Five-field cron expression matcher (M28): minute hour day-of-month month
 * day-of-week (0 = Sunday), with stars, lists (`,`), ranges (`-`) and steps
 * (star slash n).
 */
final class CronExpression
{
    /** @return self */
    public static function from(string $expression): self
    {
        $fields = preg_split('/\s+/', trim($expression)) ?: [];

        if (count($fields) !== 5) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Cron expression \"$expression\" must have 5 fields (minute hour day month weekday).",
            );
        }

        foreach ($fields as $i => $field) {
            $field = (string) $field;
            $allowed = [59, 23, 31, 12, 6][$i];
            self::validateField($field, $allowed, $expression);
        }

        return new self(array_values(array_map('strval', $fields)));
    }

    /**
     * @param list<string> $fields
     */
    private function __construct(private readonly array $fields)
    {
    }

    public function matches(\DateTimeInterface $at): bool
    {
        [$minute, $hour, $dom, $month, $dow] = $this->fields;

        if (!$this->matchesField($minute, (int) $at->format('i'))) {
            return false;
        }
        if (!$this->matchesField($hour, (int) $at->format('G'))) {
            return false;
        }
        if (!$this->matchesField($month, (int) $at->format('n'))) {
            return false;
        }

        // day-of-month / day-of-week restricted fields (standard cron semantics:
        // when both are restricted, a match on either day field runs the task)
        $domMatch = $dom === '*' || $this->matchesField($dom, (int) $at->format('j'));
        $dowMatch = $dow === '*' || $this->matchesField($dow, (int) $at->format('w'));

        if ($dom !== '*' && $dow !== '*') {
            return $domMatch || $dowMatch;
        }

        return $domMatch && $dowMatch;
    }

    private function matchesField(string $field, int $value): bool
    {
        foreach (explode(',', $field) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (str_contains($part, '/')) {
                [$base, $step] = explode('/', $part, 2);
                $stepInt = (int) $step;
                if ($stepInt <= 0) {
                    return false;
                }
            } else {
                $base = $part;
                $stepInt = 1;
            }

            if ($base === '*' || $base === '') {
                if ($value % $stepInt === 0) {
                    return true;
                }

                continue;
            }

            if (str_contains($base, '-')) {
                [$from, $to] = explode('-', $base, 2);
                $from = (int) $from;
                $to = (int) $to;
                for ($candidate = $from; $candidate <= $to; $candidate += $stepInt) {
                    if ($candidate === $value) {
                        return true;
                    }
                }

                continue;
            }

            $single = (int) $base;
            if ($stepInt > 1 || str_contains($part, '/')) {
                // stepped single value: from base upwards in steps
                $limit = self::FIELD_LIMITS[$this->fieldIndex($field)] ?? 59;
                for ($candidate = $single; $candidate <= $limit; $candidate += $stepInt) {
                    if ($candidate === $value) {
                        return true;
                    }
                }

                continue;
            }
            if ($single === $value) {
                return true;
            }
        }

        return false;
    }

    /** @var array<int, int> per-field upper bound: minute, hour, dom, month, dow */
    private const FIELD_LIMITS = [59, 23, 31, 12, 6];

    private function fieldIndex(string $field): int
    {
        foreach ($this->fields as $i => $candidate) {
            if ($candidate === $field) {
                return $i;
            }
        }

        return 0;
    }

    private static function validateField(string $field, int $allowed, string $expression): void
    {
        foreach (explode(',', $field) as $part) {
            $part = trim($part);
            if ($part === '*') {
                continue;
            }
            $base = str_contains($part, '/') ? explode('/', $part, 2)[0] : $part;
            if ($base === '*' || $base === '') {
                continue;
            }
            foreach (preg_split('/-/', $base) ?: [] as $value) {
                $value = trim((string) $value);
                if ($value === '' || !ctype_digit($value) || (int) $value > $allowed) {
                    throw new \Oikaze\Base\InvalidConfigException(
                        "Invalid cron field \"$part\" in \"$expression\".",
                    );
                }
            }
        }
    }
}

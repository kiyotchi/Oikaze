<?php

declare(strict_types=1);

namespace Oikaze\Data;

/**
 * One sort descriptor shared by grid views and REST endpoints.
 *
 * Query contract: `?sort=-created_at,id` (leading `-` = DESC, comma separated).
 * Unlisted attributes are silently ignored (URL-tamper resistance).
 */
final class Sort
{
    public string $param = 'sort';

    /** @var list<array{0: string, 1: 'ASC'|'DESC'}> effective orders, in priority order */
    private array $orders = [];

    /** @var array<string, mixed> query params kept in generated links (search filters etc.) */
    private array $baseParams = [];

    /**
     * @param list<string> $attributes sortable attributes (whitelist)
     */
    public function __construct(
        public readonly array $attributes,
        ?string $param = null,
    ) {
        if ($param !== null) {
            $this->param = $param;
        }
    }

    /**
     * @param array<string, mixed> $query raw query params
     * @param list<string> $attributes sortable whitelist
     * @param array<string, mixed> $baseParams params preserved in link() URLs
     */
    public static function fromQuery(
        array $query,
        array $attributes,
        ?string $defaultSort = null,
        array $baseParams = [],
        string $param = 'sort',
    ): self {
        $sort = new self($attributes, $param);
        $sort->baseParams = $baseParams;

        $raw = isset($query[$param]) && is_string($query[$param]) ? trim($query[$param]) : '';
        if ($raw === '' && $defaultSort !== null) {
            $raw = $defaultSort;
        }
        $sort->orders = $sort->parse($raw);

        return $sort;
    }

    /** @return list<array{0: string, 1: 'ASC'|'DESC'}> */
    public function orders(): array
    {
        return $this->orders;
    }

    /**
     * orderBy() input for \Oikaze\Db\Query / ActiveQuery.
     *
     * @return array<string, string>
     */
    public function toQueryOrders(): array
    {
        $map = [];
        foreach ($this->orders as [$attribute, $direction]) {
            $map[$attribute] ??= $direction;
        }

        return $map;
    }

    public function directionOf(string $attribute): ?string
    {
        foreach ($this->orders as [$name, $direction]) {
            if ($name === $attribute) {
                return strtolower($direction);
            }
        }

        return null;
    }

    /**
     * Sort hint for a table header ('' | ↑ | ▼).
     */
    public function indicator(string $attribute): string
    {
        return match ($this->directionOf($attribute)) {
            'asc' => ' ▲',
            'desc' => ' ▼',
            default => '',
        };
    }

    /**
     * href that toggles the attribute: unsorted → asc, asc → desc, desc → removed.
     */
    public function link(string $attribute, string $baseUrl = ''): string
    {
        $next = [];

        if (!in_array($attribute, $this->attributes, true)) {
            $current = $this->orders;
        } else {
            switch ($this->directionOf($attribute)) {
                case null:
                    $current = $this->orders;
                    $current[] = [$attribute, 'ASC'];
                    break;
                case 'asc':
                    $current = $this->withDirection($attribute, 'DESC');
                    break;
                default: // desc → remove
                    $current = $this->without($attribute);
                    break;
            }
        }

        foreach ($current as [$name, $direction]) {
            $next[] = ($direction === 'DESC' ? '-' : '') . $name;
        }

        $params = $this->baseParams;
        if ($next !== []) {
            $params[$this->param] = implode(',', $next);
        }

        $query = http_build_query($params);

        return $query === '' ? $baseUrl : $baseUrl . '?' . $query;
    }

    /** @return list<array{0: string, 1: 'ASC'|'DESC'}> */
    private function parse(string $raw): array
    {
        $orders = [];
        foreach (explode(',', $raw) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            $direction = 'ASC';
            if (str_starts_with($token, '-')) {
                $direction = 'DESC';
                $token = substr($token, 1);
            }
            $attribute = trim($token);
            if ($attribute === '' || !in_array($attribute, $this->attributes, true)) {
                continue; // unlisted → ignored
            }
            $orders[] = [$attribute, $direction];
        }

        return $orders;
    }

    /**
     * @return list<array{0: string, 1: 'ASC'|'DESC'}>
     */
    private function withDirection(string $attribute, string $direction): array
    {
        $orders = [];
        foreach ($this->orders as [$name, $dir]) {
            $directionNow = $name === $attribute ? $direction : $dir;
            assert($directionNow === 'ASC' || $directionNow === 'DESC');
            $orders[] = [$name, $directionNow];
        }

        return $orders;
    }

    /**
     * @return list<array{0: string, 1: 'ASC'|'DESC'}>
     */
    private function without(string $attribute): array
    {
        return array_values(array_filter(
            $this->orders,
            static fn (array $order): bool => $order[0] !== $attribute,
        ));
    }
}

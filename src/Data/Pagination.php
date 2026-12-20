<?php

declare(strict_types=1);

namespace Oikaze\Data;

/**
 * Page descriptor shared by grid views and REST endpoints.
 *
 * Query contract: `?page=2&per-page=20` (same as the API generator).
 */
final class Pagination
{
    public function __construct(
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
        /** @var array<string, mixed> params preserved in link() URLs */
        private readonly array $baseParams = [],
        public readonly string $pageParam = 'page',
        public readonly string $perPageParam = 'per-page',
    ) {
    }

    /**
     * @param array<string, mixed> $query raw query params
     * @param array<string, mixed> $baseParams params preserved in link() URLs
     */
    public static function fromQuery(
        array $query,
        int $total,
        int $defaultPerPage = 20,
        int $maxPerPage = 100,
        array $baseParams = [],
    ): self {
        $perPage = (int) ($query['per-page'] ?? $defaultPerPage);
        $perPage = max(1, min($maxPerPage, $perPage));

        $page = max(1, (int) ($query['page'] ?? 1));
        $pageCount = $total === 0 ? 1 : max(1, (int) ceil($total / $perPage));
        $page = min($page, $pageCount);

        return new self($page, $perPage, $total, $baseParams);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function pageCount(): int
    {
        return $this->total === 0 ? 1 : max(1, (int) ceil($this->total / $this->perPage));
    }

    /**
     * hrefs for each page (1..pageCount), preserving other query params.
     *
     * @return list<array{0: int, 1: string}> page number => URL
     */
    public function links(string $baseUrl = ''): array
    {
        $links = [];
        for ($p = 1; $p <= $this->pageCount(); $p++) {
            $params = $this->baseParams;
            $params[$this->pageParam] = $p;
            $params[$this->perPageParam] = $this->perPage;
            $query = http_build_query($params);
            $links[] = [$p, $query === '' ? $baseUrl : $baseUrl . '?' . $query];
        }

        return $links;
    }
}

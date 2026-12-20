<?php

declare(strict_types=1);

namespace Oikaze\Spa;

/**
 * Resolves build manifests for the SPA shell (M32). Two formats:
 *
 * - `oikaze`: `{"scripts": [...], "styles": [...], "preload": [...]}`
 * - `vite`:   `{"resources/js/app.js": {"file": "assets/app-x.js",
 *             "css": [...], "imports": ["resources/js/other.js"], ...}}`
 *   (entries are followed transitively, deduplicated)
 *
 * A missing or unparseable manifest resolves to empty lists (a warning is
 * handed to the optional logger) — a broken build must not throw 500s.
 */
final class ManifestResolver
{
    /** @var 'oikaze'|'vite' */
    public string $format = 'oikaze';

    public function __construct(
        public ?string $path = null,
        ?string $format = 'oikaze',
        public string $entry = 'resources/js/app.js',
        public ?\Psr\Log\LoggerInterface $logger = null,
    ) {
        $this->format = $format === 'vite' ? 'vite' : 'oikaze';
    }

    /**
     * @return array{styles: list<string>, scripts: list<string>, preload: list<string>}
     */
    public function resolve(): array
    {
        if ($this->path === null || !is_file($this->path)) {
            $this->warn('SPA manifest not found; serving shell without app assets'
                . ($this->path !== null ? ' (' . $this->path . ')' : ''));

            return ['styles' => [], 'scripts' => [], 'preload' => []];
        }

        $data = json_decode((string) file_get_contents($this->path), true);
        if (!is_array($data)) {
            $this->warn("SPA manifest at {$this->path} is not valid JSON");

            return ['styles' => [], 'scripts' => [], 'preload' => []];
        }

        if ($this->format === 'oikaze') {
            return [
                'styles' => self::stringList($data['styles'] ?? []),
                'scripts' => self::stringList($data['scripts'] ?? []),
                'preload' => self::stringList($data['preload'] ?? []),
            ];
        }

        // vite format: follow the entry graph
        $styles = [];
        $scripts = [];
        $visited = [];

        $collect = static function (string $key) use (&$collect, $data, &$styles, &$scripts, &$visited): void {
            if (isset($visited[$key]) || !isset($data[$key]) || !is_array($data[$key])) {
                return;
            }
            $visited[$key] = true;
            $chunk = $data[$key];

            foreach ((array) ($chunk['imports'] ?? []) as $import) {
                if (is_string($import)) {
                    $collect($import);
                }
            }

            foreach (self::stringList($chunk['css'] ?? []) as $css) {
                if (!in_array($css, $styles, true)) {
                    $styles[] = $css;
                }
            }
            if (is_string($chunk['file'] ?? null) && $chunk['file'] !== '') {
                if (!in_array($chunk['file'], $scripts, true)) {
                    $scripts[] = (string) $chunk['file'];
                }
            }
        };

        $collect($this->entry);
        if ($scripts === [] && $styles === []) {
            $this->warn("SPA manifest at {$this->path} has no entry for {$this->entry}");
        }

        return ['styles' => $styles, 'scripts' => $scripts, 'preload' => []];
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $item): string => is_string($item) ? $item : '', $value),
            static fn (string $item): bool => $item !== '',
        ));
    }

    private function warn(string $message): void
    {
        $this->logger?->warning($message, ['category' => 'spa']);
    }
}

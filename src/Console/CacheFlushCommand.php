<?php

declare(strict_types=1);

namespace Oikaze\Console;

/** `cache/flush`: removes cached files from a directory. */
final class CacheFlushCommand extends Command
{
    public function name(): string
    {
        return 'cache/flush';
    }

    public function describe(): string
    {
        return 'Delete cache files (`--path=runtime/cache`)';
    }

    public function run(array $args = []): int
    {
        $path = $this->optValue($args, 'path', 'runtime/cache') ?? 'runtime/cache';

        if (!is_dir($path)) {
            echo \Oikaze\Base\I18N::translate('cli', 'cacheNothingToFlush', ['path' => $path]) . "\n";

            return 0;
        }

        // default FileCache store lives in the same directory (`runtime/cache`)
        $removed = (new \Oikaze\Cache\FileCache($path))->flush();

        echo \Oikaze\Base\I18N::translate('cli', 'cacheRemoved', ['count' => $removed, 'path' => $path]) . "\n";

        return 0;
    }
}

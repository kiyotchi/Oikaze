<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\InvalidConfigException;

/**
 * `soyokaze migration`: generates a migration skeleton at
 * `migrations/M<12-digit-version>_<name>.php` (M27). Edit the up()/down()
 * bodies; the file can be renamed only before it has been applied.
 */
final class MigrationGenerator
{
    private TemplateLoader $loader;

    public function __construct(
        public string $migrationsDir = 'migrations',
        ?TemplateLoader $loader = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    public function generate(string $name): GeneratedFile
    {
        $name = strtolower(trim($name));
        $sanitized = trim(preg_replace('/[^a-z0-9]+/', '_', $name) ?? $name, '_');

        if ($sanitized === '') {
            throw new InvalidConfigException(
                'soyokaze migration requires a name made of letters, digits, dots, dashes or underscores.',
            );
        }

        // same convention as the bundled test migrations: the class name is the
        // full file basename — M + 12 digits + '_' + name (Migrator-compatible)
        $version = 'M' . date('ymdHis') . '_' . $sanitized;

        $content = $this->loader->render('migration', 'migration', [
            '%VERSION%' => $version,
            '%NAME%' => $sanitized,
        ]);

        return new GeneratedFile($this->migrationsDir . '/' . $version . '.php', $content);
    }
}

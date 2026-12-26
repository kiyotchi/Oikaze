<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Soyokaze\MigrationGenerator;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * `migrate/create`: generates a migration skeleton in the migrations
 * directory (M87). Same template/rules as `soyokaze migration`:
 * `migrations/M<12-digit-version>_<name>.php`, class name == file name.
 */
final class MigrateCreateCommand extends Command
{
    public function name(): string
    {
        return 'migrate/create';
    }

    public function describe(): string
    {
        return 'Create a migration skeleton (`migrate/create --name=create_posts [--path=migrations]`)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--name=NAME' => 'migration name (kebab/snake; sanitized)',
            '--path=DIR' => 'migrations directory (default: migrations)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $name = (string) ($this->optValue($args, 'name') ?? '');
        $path = rtrim((string) ($this->optValue($args, 'path', 'migrations') ?? 'migrations'), '/');

        if ($name === '') {
            $name = $this->positionals($args)[0] ?? '';
        }

        $file = (new MigrationGenerator($path, TemplateLoader::default()))->generate($name);

        // 秒単位のバージョン名なので既存衝突は稀。万一同名があれば上書きせず案内
        if ($file->existsOnDisk() && !$this->hasFlag($args, '--force', '-f')) {
            echo \Oikaze\Base\I18N::translate('generator', 'skip', ['path' => $file->path]) . "\n";

            return 1;
        }
        $file->write(true);
        echo \Oikaze\Base\I18N::translate('generator', 'wrote', ['path' => $file->path]) . "\n";

        return 0;
    }
}

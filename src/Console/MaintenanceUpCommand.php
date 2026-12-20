<?php

declare(strict_types=1);

namespace Oikaze\Console;

/**
 * `up`: leaves maintenance mode by removing the down-file (M44).
 */
final class MaintenanceUpCommand extends Command
{
    public function name(): string
    {
        return 'up';
    }

    public function describe(): string
    {
        return 'Leave maintenance mode (remove the `runtime/down` file created by `oikaze down`)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--file=PATH' => 'down-file location (default: runtime/down)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $downFile = $this->optValue($args, 'file', 'runtime/down') ?? 'runtime/down';
        $removed = \Oikaze\Web\MaintenanceModeMiddleware::setUp($downFile);

        echo \Oikaze\Base\I18N::translate('cli', $removed ? 'maintenanceUp' : 'maintenanceUpNoFile', ['file' => $downFile]) . "\n";

        return 0;
    }
}

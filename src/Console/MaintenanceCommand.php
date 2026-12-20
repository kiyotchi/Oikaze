<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Web\MaintenanceModeMiddleware;

/**
 * `down`: puts the application into maintenance mode by writing the
 * `runtime/down` file consumed by MaintenanceModeMiddleware (M44).
 *
 *   bin/oikaze down --message="Deploying..." --retry=300 --secret=xyz
 *   bin/oikaze up   (MaintenanceUpCommand reverts)
 */
final class MaintenanceCommand extends Command
{
    public function name(): string
    {
        return 'down';
    }

    public function describe(): string
    {
        return 'Enable maintenance mode (`--message=... --retry=300 --secret=mysecret`; `up` reverts)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--message=TEXT' => 'shown to visitors (also sent as X-Oikaze-Message)',
            '--retry=SECONDS' => 'Retry-After value (default: 60)',
            '--secret=VALUE' => 'bypass: GET /{secret} sets the bypass cookie',
            '--file=PATH' => 'down-file location (default: runtime/down)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $downFile = $this->optValue($args, 'file', 'runtime/down') ?? 'runtime/down';

        MaintenanceModeMiddleware::setDown(
            $downFile,
            $this->optValue($args, 'message'),
            (int) ($this->optValue($args, 'retry', '60') ?? 60),
        );

        echo \Oikaze\Base\I18N::translate('cli', 'maintenanceDown', ['file' => $downFile]) . "\n";

        $secret = $this->optValue($args, 'secret');
        if (is_string($secret) && $secret !== '') {
            echo \Oikaze\Base\I18N::translate('cli', 'maintenanceSecret', [
                'secret' => $secret,
                'cookie' => MaintenanceModeMiddleware::SECRET_COOKIE,
            ]) . "\n";
        }

        return 0;
    }
}

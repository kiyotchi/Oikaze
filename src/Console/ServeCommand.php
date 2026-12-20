<?php

declare(strict_types=1);

namespace Oikaze\Console;

/**
 * `serve`: runs PHP's built-in server with the project's router.php.
 */
final class ServeCommand extends Command
{
    public function name(): string
    {
        return 'serve';
    }

    public function describe(): string
    {
        return 'Run the development server (`serve [host:port|port|router.php]`)';
    }

    public function run(array $args = []): int
    {
        $router = 'router.php';
        $address = '0.0.0.0:8080';

        foreach ($this->positionals($args) as $arg) {
            if (str_contains($arg, ':')) {
                $address = $arg; // e.g. 0.0.0.0:9000
            } elseif (ctype_digit($arg)) {
                $address = '0.0.0.0:' . $arg; // port only
            } else {
                $router = $arg; // router script path
            }
        }

        echo \Oikaze\Base\I18N::translate('cli', 'serveStarted', ['app' => \Oikaze\Base\I18N::appName(), 'address' => $address]) . "\n";
        echo \Oikaze\Base\I18N::translate('cli', 'servePressCtrlC') . "\n";

        \passthru(
            \escapeshellarg(\PHP_BINARY)
            . ' -S ' . \escapeshellarg($address)
            . ' ' . \escapeshellarg($router),
            $exitCode,
        );

        return $exitCode;
    }
}

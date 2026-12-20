<?php

declare(strict_types=1);

namespace Oikaze\Console;

/**
 * Minimal console application: resolves a command name to a command
 * class and runs it. Exit codes: 0 = ok, 1 = general failure, 2 = usage error.
 */
final class Application
{
    /**
     * @param array<string, class-string<Command>> $commands command name => class
     * @param string|null $envPath `.env` loaded from CWD before any command runs;
     *        null disables loading (env vars must then be provided by the shell)
     */
    public function __construct(
        private readonly array $commands = [],
        private ?string $title = null,
        private readonly ?string $envPath = '.env',
    ) {
    }

    /** Console title: custom title or `{app} Console` (localized, app name aware). */
    private function title(): string
    {
        return $this->title ?? \Oikaze\Base\I18N::translate('cli', 'consoleTitle', [
            'app' => \Oikaze\Base\I18N::appName(),
        ]);
    }

    /** @param list<string> $argv */
    public function run(array $argv): int
    {
        if ($this->envPath !== null) {
            \Oikaze\Support\Env::load($this->envPath);
        }

        $name = $argv[1] ?? 'list';
        $args = \array_slice($argv, 2);

        if ($name === 'list' || $name === 'help') {
            return $this->printCommands();
        }

        $class = $this->commands[$name] ?? null;
        if ($class === null) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'unknownCommand', ['name' => $name]) . "\n\n" . $this->commandList());

            return 2;
        }

        if ($this->helpRequested($args)) {
            echo $this->commandHeader($name, $class);

            return 0;
        }

        $command = new $class();

        try {
            return $command->run($args);
        } catch (\Throwable $e) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'error', ['message' => $e->getMessage()]) . "\n");

            return 1;
        }
    }

    /**
     * @param list<string> $args
     */
    private function helpRequested(array $args): bool
    {
        foreach ($args as $arg) {
            if (in_array($arg, ['-h', '--help'], true)) {
                return true;
            }
        }

        return false;
    }

    private function commandHeader(string $name, string $class): string
    {
        $command = new $class();
        $describe = method_exists($command, 'describe') ? $command->describe() : '';

        $header = $this->title() . " — $name\n  $describe\n";
        if ($command instanceof Command && $command->options() !== []) {
            $header .= $command->optionsHelp();
        }

        return $header;
    }

    private function printCommands(): int
    {
        echo $this->title() . "\n\n" . \Oikaze\Base\I18N::translate('cli', 'availableCommands') . "\n";

        foreach ($this->commands as $name => $class) {
            $command = new $class();
            $describe = method_exists($command, 'describe') ? $command->describe() : '';

            echo '  ', str_pad($name, 14), ($describe === '' ? '' : ' ' . $describe), "\n";
        }

        return 0;
    }

    private function commandList(): string
    {
        $lines = [\Oikaze\Base\I18N::translate('cli', 'availableCommands')];
        foreach ($this->commands as $name => $class) {
            $lines[] = '  ' . $name;
        }

        return implode("\n", $lines) . "\n";
    }
}

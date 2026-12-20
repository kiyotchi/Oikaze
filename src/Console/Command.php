<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Db\Connection;

/**
 * Base class for console commands.
 */
abstract class Command
{
    /** command name, e.g. "queue/listen" */
    abstract public function name(): string;

    /** one-line description, shown by `list` and `--help` */
    abstract public function describe(): string;

    /**
     * Option documentation shown by `--help` (M28): option => description.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return [];
    }

    /** @param list<string> $args */
    abstract public function run(array $args): int;

    // ---- output / interaction helpers (M28) --------------------------------

    /**
     * Option list rendered by `--help` (`  --address=ADDR   description`).
     *
     * @return string
     */
    public function optionsHelp(): string
    {
        $options = $this->options();
        if ($options === []) {
            return '';
        }

        $lines = [\Oikaze\Base\I18N::translate('cli', 'optionsHeader')];
        $width = max(array_map('strlen', array_keys($options)));
        foreach ($options as $option => $description) {
            $lines[] = '    ' . str_pad($option, $width + 2) . $description;
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * @return resource the stream for info()/confirm()/table()/progress output
     *                   (tests override this)
     */
    protected function stdout()
    {
        return \STDOUT;
    }

    /**
     * @return resource the stream for warn()/error() output (tests override this)
     */
    protected function stderr()
    {
        return \STDERR;
    }

    /**
     * Reads one line from STDIN (tests override this). Returns null on EOF.
     */
    protected function readLine(): ?string
    {
        if (!is_resource(\STDIN) || feof(\STDIN)) {
            return null;
        }

        $line = \fgets(\STDIN);
        if ($line === false) {
            return null;
        }

        return trim((string) $line);
    }

    public function info(string $message): void
    {
        fwrite($this->stdout(), $message . "\n");
    }

    public function warn(string $message): void
    {
        fwrite($this->stderr(), $message . "\n");
    }

    public function error(string $message): void
    {
        fwrite($this->stderr(), $message . "\n");
    }

    /**
     * Prompts for a text value; non-interactive stdin (tests, CI) falls back
     * to $default.
     */
    public function ask(string $question, ?string $default = null): ?string
    {
        $suffix = $default !== null && $default !== '' ? ' [' . $default . ']' : '';
        fwrite($this->stdout(), $question . $suffix . ': ');

        $answer = $this->readLine();

        return ($answer === null || $answer === '') ? $default : $answer;
    }

    /**
     * Yes / no prompt — "y", "yes", "1" (any case) is accepted as yes.
     */
    public function confirm(string $question, bool $default = false): bool
    {
        $suffix = ' [' . ($default ? 'yes' : 'no') . ']';
        fwrite($this->stdout(), $question . $suffix . ' (y/N): ');

        $answer = $this->readLine();
        if ($answer === null || $answer === '') {
            return $default;
        }

        return in_array(strtolower($answer), ['y', 'yes', '1', 'true'], true);
    }

    /**
     * Numbered choice prompt; validates the input and falls back to
     * $defaultIndex when non-interactive or on empty input.
     *
     * @param list<string> $options
     */
    public function choice(string $question, array $options, int $defaultIndex = 0): string
    {
        if ($options === []) {
            throw new \InvalidArgumentException('choice() requires at least one option.');
        }

        foreach ($options as $i => $option) {
            fwrite($this->stdout(), '  [' . ($i + 1) . '] ' . $option . "\n");
        }
        fwrite($this->stdout(), $question . ' [' . ($defaultIndex + 1) . ']: ');

        $answer = $this->readLine();
        if ($answer === null || $answer === '') {
            return $options[$defaultIndex];
        }
        if (ctype_digit($answer) && isset($options[(int) $answer - 1])) {
            return $options[(int) $answer - 1];
        }
        foreach ($options as $option) {
            if (strcasecmp($option, $answer) === 0) {
                return $option;
            }
        }

        return $options[$defaultIndex];
    }

    /**
     * Renders rows as an aligned ASCII table with headers.
     *
     * @param list<array<string, mixed>|list<mixed>> $rows
     * @param list<string>|null $headers when null and rows are hashes, keys of row 0
     */
    public function table(array $rows, ?array $headers = null): void
    {
        fwrite($this->stdout(), self::formatTable($rows, $headers));
    }

    /**
     * @param list<array<string, mixed>|list<mixed>> $rows
     * @param list<string>|null $headers
     */
    public static function formatTable(array $rows, ?array $headers = null): string
    {
        if ($rows === []) {
            return "(no rows)\n";
        }

        if ($headers === null && is_array($rows[0]) && !array_is_list($rows[0])) {
            $headers = array_map('strval', array_keys($rows[0]));
        }
        $headers ??= [];

        $rows = array_values(array_map(
            static fn (array $row): array => array_values(array_map(
                static fn (mixed $value): string => is_scalar($value) || $value === null
                    ? (string) $value
                    : (string) json_encode($value),
                $row,
            )),
            $rows,
        ));

        $widths = [];
        foreach ($rows as $cells) {
            foreach ($cells as $i => $text) {
                $widths[$i] = max($widths[$i] ?? 0, mb_strlen((string) $text));
            }
        }
        foreach ($headers as $i => $header) {
            $widths[$i] = max($widths[$i] ?? 0, mb_strlen((string) $header));
        }

        $lines = [];
        if ($headers !== []) {
            $line = '';
            foreach ($headers as $i => $header) {
                $line .= ' ' . self::padMb((string) $header, $widths[$i]) . ' |';
            }
            $lines[] = rtrim($line, ' |');
            $lines[] = str_repeat(
                '-',
                (int) array_sum(array_map('intval', $widths)) + count($widths) * 3 - 1,
            );
        }
        foreach ($rows as $cells) {
            $line = '';
            foreach ($cells as $i => $text) {
                $line .= ' ' . self::padMb((string) $text, $widths[$i] ?? 0) . ' |';
            }
            $lines[] = rtrim($line, ' |');
        }

        return implode("\n", $lines) . "\n";
    }

    /** multibyte-aware str_pad */
    private static function padMb(string $text, int $width): string
    {
        $len = mb_strlen($text);
        if ($len >= $width) {
            return $text;
        }

        return $text . str_repeat(' ', $width - $len);
    }

    /**
     * Starts a progress bar printing to the same stream as info().
     */
    public function progress(int $total = 0): ProgressBar
    {
        return new ProgressBar($this->stdout(), $total);
    }

    // ---- helpers -----------------------------------------------------------

    /** @param list<string> $args */
    protected function hasFlag(array $args, string ...$flags): bool
    {
        foreach ($args as $arg) {
            if (in_array($arg, $flags, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Value of `--{option}=x`, or the default.
     *
     * @param list<string> $args
     */
    protected function optValue(array $args, string $option, ?string $default = null): ?string
    {
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--' . $option . '=')) {
                return substr($arg, \strlen('--' . $option . '='));
            }
        }

        return $default;
    }

    /**
     * @param list<string> $args non-flag args
     * @return list<string>
     */
    protected function positionals(array $args): array
    {
        return array_values(array_filter($args, static fn (string $a): bool => !str_starts_with($a, '--')));
    }

    /**
     * Builds a connection from `--config={file}` or, without a config file,
     * from the environment: OIKAZE_DB_DSN / OIKAZE_DB_USER / OIKAZE_DB_PASS
     * (loaded from `.env` by the console application). The legacy
     * `config/console.php` is still honored as a last resort.
     *
     * @param list<string> $args
     */
    protected function connectionFromArgs(array $args): Connection
    {
        $configFile = $this->optValue($args, 'config');

        if ($configFile !== null && $configFile !== '' && is_file($configFile)) {
            $config = (array) require $configFile;

            if ((string) ($config['dsn'] ?? '') === '') {
                fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'configMissingDsn', ['file' => $configFile]) . "\n");

                throw new \RuntimeException('Invalid config file: missing dsn.');
            }
        } else {
            $dsn = (string) \Oikaze\Support\Env::get('OIKAZE_DB_DSN', '');

            if ($dsn !== '') {
                $config = [
                    'dsn' => $dsn,
                    'username' => \Oikaze\Support\Env::get('OIKAZE_DB_USER', '') ?? '',
                    'password' => \Oikaze\Support\Env::get('OIKAZE_DB_PASS', '') ?? '',
                ];
            } elseif (is_file('config/console.php')) {
                // legacy fallback
                $config = (array) require 'config/console.php';
            } else {
                fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'dbNotConfigured', ['file' => '{file}']) . "\n");

                throw new \RuntimeException('Database configuration missing (see .env / OIKAZE_DB_DSN).');
            }
        }

        return new Connection([
            'dsn' => (string) ($config['dsn'] ?? ''),
            'username' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Console;

/**
 * Simple text progress bar (M28):
 *
 *   $bar = new ProgressBar(\STDOUT, 100);
 *   foreach (...) { ...; $bar->advance(); }
 *   $bar->finish();
 *
 * Renders `\r`-updating lines like `Progress  42/100 [====>   ] 42%`.
 */
final class ProgressBar
{
    /** @var resource */
    private $stream;

    private int $total = 0;

    private int $current = 0;

    private int $barWidth = 30;

    /** @param resource $stream */
    public function __construct($stream, int $total = 0)
    {
        $this->stream = $stream;
        $this->total = $total;
    }

    public function start(): void
    {
        $this->render();
    }

    public function advance(int $step = 1): void
    {
        $this->current += $step;
        $this->render();
    }

    public function setCurrent(int $current): void
    {
        $this->current = $current;
        $this->render();
    }

    /**
     * Appends a label shown next to the counter (e.g. the current item name).
     */
    public function message(string $text): void
    {
        $this->message = $text;
        $this->render();
    }

    public function finish(): void
    {
        $this->current = $this->total;
        $this->render();
        fwrite($this->stream, "\n");
    }

    public function complete(): bool
    {
        return $this->total > 0 && $this->current >= $this->total;
    }

    private string $message = '';

    private function render(): void
    {
        if ($this->total > 0) {
            $ratio = min(1, $this->current / $this->total);
            $percent = (int) \round($ratio * 100);
            $filled = (int) \round($ratio * $this->barWidth);

            $text = \sprintf(
                "\rProgress %d/%d [%s%s] %d%%%s",
                $this->current,
                $this->total,
                str_repeat('=', $filled),
                $filled < $this->barWidth ? str_repeat(' ', $this->barWidth - $filled) : '',
                $percent,
                $this->message !== '' ? ' ' . $this->message : '',
            );
        } else {
            $text = "\rProgress " . $this->current
                . ($this->message !== '' ? ' ' . $this->message : '');
        }

        fwrite($this->stream, $text);
    }
}

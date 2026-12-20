<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%;

use Oikaze\Console\Command;

final class %CLASS% extends Command
{
    public function name(): string
    {
        return '%NAME%';
    }

    public function describe(): string
    {
        return 'TODO: describe %NAME%';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            // '--config=FILE' => 'database config',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $this->info('Hello from %NAME%');

        return 0;
    }
}

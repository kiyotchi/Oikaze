<?php

declare(strict_types=1);

namespace Oikaze\Log;

use Psr\Log\LoggerInterface;

/**
 * Multi-target PSR-3 logger (M28). Entries are dispatched to every
 * {@see TargetInterface} that accepts the level/category; the legacy
 * "single file path" constructor keeps working.
 *
 *   $logger = new Logger(null, [
 *       'targets' => [
 *           new FileTarget(['path' => 'runtime/logs/app.log']),
 *           ['class' => \Oikaze\Log\StreamTarget::class, 'stream' => 'php://stderr', 'levels' => ['error']],
 *       ],
 *       'except' => ['sql'],
 *   ]);
 *
 * Targets given as class-strings or `['class' => ..., ...props]` arrays are
 * instantiated lazily (all bundled targets take a `array $config` constructor).
 *
 * Category: pass `category` in the context (`$logger->info('slow query', ['category' => 'sql'])`;
 * defaults to 'application'). PSR-3 message placeholders `{name}` are expanded
 * from the context and the consumed keys are removed from what targets receive.
 */
final class Logger implements LoggerInterface
{
    use \Psr\Log\LoggerTrait;

    /**
     * Targets as instances, class strings or `['class' => ..., ...props]`
     * arrays (the latter two are instantiated lazily, once).
     *
     * @var list<TargetInterface|class-string<TargetInterface>|array<string, mixed>>
     */
    public array $targets = [];

    /** legacy convenience: implicit file target when set (and no targets given) */
    public ?string $path = null;

    /** @var list<string> categories skipped by every target */
    public array $except = [];

    /** @var list<TargetInterface>|null */
    private ?array $resolved = null;

    /**
     * @param array<string, mixed> $config property overrides (targets/path/except)
     */
    public function __construct(?string $path = null, array $config = [])
    {
        $this->path = $path;
        foreach ($config as $name => $value) {
            if (!is_string($name) || $name === 'resolved') {
                continue;
            }
            if (property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    public function addTarget(TargetInterface $target): void
    {
        $this->targets[] = $target;
        $this->resolved = null;
    }

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $level = strtolower((string) $level);
        $category = 'application';
        if (is_string($context['category'] ?? null)) {
            $category = $context['category'];
            unset($context['category']);
        }

        [$message, $context] = self::expand((string) $message, $context);

        if (in_array($category, $this->except, true)) {
            return;
        }

        foreach ($this->resolveTargets() as $target) {
            $target->collect($level, $category, $message, $context);
        }
    }

    /**
     * PSR-3 placeholder expansion: `{key}` is replaced with the context value
     * (string|scalar|Stringable) and the key is removed from the context.
     *
     * @param array<string, mixed> $context
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function expand(string $message, array $context): array
    {
        if ($context === []) {
            return [$message, $context];
        }

        $remaining = [];
        $placeholders = [];
        foreach ($context as $key => $value) {
            if (is_string($key)
                && str_contains($message, '{' . $key . '}')
                && (is_scalar($value) || $value instanceof \Stringable)
            ) {
                $placeholders['{' . $key . '}'] = (string) $value;
                continue;
            }
            $remaining[$key] = $value;
        }

        return [strtr($message, $placeholders), $remaining];
    }

    /**
     * @return list<TargetInterface>
     */
    private function resolveTargets(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $targets = [];
        foreach ($this->targets as $spec) {
            if ($spec instanceof TargetInterface) {
                $targets[] = $spec;

                continue;
            }

            $class = is_string($spec) ? $spec : (string) ($spec['class'] ?? '');
            $props = is_array($spec) ? $spec : [];
            unset($props['class']);

            if ($class === '' || !class_exists($class) || !is_subclass_of($class, TargetInterface::class)) {
                throw new \Oikaze\Base\InvalidConfigException(
                    'Logger targets must be TargetInterface instances, class strings or ["class" => ...] arrays.',
                );
            }

            /** @var TargetInterface $target */
            $target = new $class($props);
            $targets[] = $target;
        }

        if ($this->path !== null && $targets === []) {
            $targets[] = new FileTarget(['path' => $this->path]);
        }

        return $this->resolved = $targets;
    }
}

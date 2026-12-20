<?php

declare(strict_types=1);

namespace Oikaze\Testing;

use Oikaze\Queue\InMemoryQueueDriver;

/**
 * Queue fake (M41) — the InMemory driver with push assertions:
 *
 *   $queue = $this->fakeQueue();
 *   ... action that pushes jobs ...
 *   $queue->assertPushed(WelcomeJob::class);
 *   $queue->assertPushed(WelcomeJob::class, fn ($job) => $job->email === 'a@b.c', times: 2);
 */
final class FakeQueue extends InMemoryQueueDriver
{
    /**
     * All pushed job objects (unserialized) of $jobClass.
     *
     * @param class-string $jobClass
     * @return list<object>
     */
    public function jobsOf(string $jobClass): array
    {
        $objects = [];
        foreach ($this->jobs as $job) {
            $payload = @unserialize((string) $job['payload'], ['allowed_classes' => true]);
            if ($payload instanceof $jobClass) {
                $objects[] = $payload;
            }
        }

        return $objects;
    }

    /**
     * @param class-string $jobClass
     * @param callable(object): bool|null $filter
     */
    public function pushed(string $jobClass, ?callable $filter = null): int
    {
        if (!class_exists($jobClass)) {
            throw new \InvalidArgumentException("Unknown job class \"$jobClass\".");
        }
        $count = 0;
        foreach ($this->jobs as $job) {
            $payload = @unserialize((string) $job['payload'], ['allowed_classes' => true]);
            if (!($payload instanceof $jobClass)) {
                continue;
            }
            if ($filter !== null && !$filter($payload)) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    /**
     * @param class-string $jobClass
     * @param callable(object): bool|null $filter
     */
    public function assertPushed(string $jobClass, ?callable $filter = null, int $times = 1): void
    {
        $actual = $this->pushed($jobClass, $filter);
        \PHPUnit\Framework\Assert::assertSame(
            $times,
            $actual,
            "Expected $times push(es) of $jobClass, got {$actual}.",
        );
    }

    public function assertNothingPushed(): void
    {
        \PHPUnit\Framework\Assert::assertSame(0, count($this->jobs), 'Expected no pushed jobs.');
    }
}

# class Oikaze\Testing\FakeQueue

Queue fake (M41) — the InMemory driver with push assertions:

```php
FakeQueue extends InMemoryQueueDriver implements QueueDriverInterface
```

```php
namespace Oikaze\Testing;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->assertNothingPushed() : void` | — |
| `->assertPushed(string $jobClass, ?callable $filter = null, int $times = 1) : void` | — |
| `->jobsOf(string $jobClass) : array` | All pushed job objects (unserialized) of $jobClass |
| `->pushed(string $jobClass, ?callable $filter = null) : int` | — |

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\Component;
use Oikaze\Base\UnknownPropertyException;
use Oikaze\Events\Event;
use PHPUnit\Framework\TestCase;

final class ComponentTest extends TestCase
{
    public function testSetterPropertyMapping(): void
    {
        $component = new class () extends Component {
            private ?string $label = null;

            public function setLabel(string $label): void
            {
                $this->label = strtoupper($label);
            }

            public function getLabel(): string
            {
                return (string) $this->label;
            }
        };

        $component->configure(['label' => 'oikaze']);

        self::assertSame('OIKAZE', $component->label);
    }

    public function testPublicPropertyAssignment(): void
    {
        $component = new class () extends Component {
            public int $count = 0;
        };

        $component->count = 3;

        self::assertSame(3, $component->count);
    }

    public function testUnknownPropertyThrows(): void
    {
        $this->expectException(UnknownPropertyException::class);

        $component = new class () extends Component {
        };
        $component->configure(['missing' => 1]);
    }

    public function testEvents(): void
    {
        $component = new class () extends Component {
        };
        $fired = [];
        $component->on('boot', static function (Event $event) use (&$fired): void {
            $fired[] = $event->name;
        });

        $component->trigger(new Event('boot', $component));
        $component->trigger(new Event('boot', $component));

        self::assertCount(2, $fired);

        $component->off('boot');
        $component->trigger(new Event('boot', $component));

        self::assertCount(2, $fired);
    }
}

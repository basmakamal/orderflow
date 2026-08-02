<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Application\Port\EventBus;
use Orderflow\Domain\Shared\DomainEvent;

final class RoutingEventBus implements EventBus
{
    /** @var list<DomainEvent> */
    public array $published = [];

    /** @var array<class-string, list<callable>> */
    private array $listeners = [];

    public function subscribe(string $eventClass, callable $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->published[] = $event;

            foreach ($this->listeners[$event::class] ?? [] as $listener) {
                $listener($event);
            }
        }
    }

    /**
     * @param  class-string  $eventClass
     * @return list<DomainEvent>
     */
    public function publishedOfType(string $eventClass): array
    {
        return array_values(array_filter(
            $this->published,
            static fn (DomainEvent $event): bool => $event instanceof $eventClass,
        ));
    }
}

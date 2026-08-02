<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Bus;

use Illuminate\Contracts\Events\Dispatcher;
use Orderflow\Application\Port\EventBus;
use Orderflow\Domain\Shared\DomainEvent;

final class LaravelEventBus implements EventBus
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}

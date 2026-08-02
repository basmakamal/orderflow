<?php

declare(strict_types=1);

namespace Orderflow\Application\Port;

use Orderflow\Domain\Shared\DomainEvent;

interface EventBus
{
    public function publish(DomainEvent ...$events): void;
}

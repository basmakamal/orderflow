<?php

declare(strict_types=1);

namespace Orderflow\Domain\Inventory\Event;

use Orderflow\Domain\Shared\DomainEvent;

final class StockCommitted implements DomainEvent
{
    public function __construct(
        public readonly string $sku,
        public readonly int $quantity,
        public readonly string $orderId,
        private readonly \DateTimeImmutable $occurredAt,
    ) {
    }

    public function aggregateId(): string
    {
        return $this->sku;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}

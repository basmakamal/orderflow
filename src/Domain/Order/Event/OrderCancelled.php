<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order\Event;

use Orderflow\Domain\Shared\DomainEvent;

final class OrderCancelled implements DomainEvent
{
    /**
     * @param list<array{sku: string, quantity: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
        public readonly array $lines,
        public readonly bool $stockWasReserved,
        private readonly \DateTimeImmutable $occurredAt,
    ) {
    }

    public function aggregateId(): string
    {
        return $this->orderId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}

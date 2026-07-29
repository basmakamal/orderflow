<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order\Event;

use Orderflow\Domain\Shared\DomainEvent;

final class OrderPlaced implements DomainEvent
{
    /**
     * @param list<array{sku: string, quantity: int}> $lines
     */
    public function __construct(
        public readonly string $orderId,
        public readonly array $lines,
        public readonly int $totalAmount,
        public readonly string $currency,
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

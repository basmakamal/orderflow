<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order\Event;

use Orderflow\Domain\Shared\DomainEvent;

final class OrderPaid implements DomainEvent
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $paymentReference,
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

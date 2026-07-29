<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping\Event;

use Orderflow\Domain\Shared\DomainEvent;

final class ShipmentDispatched implements DomainEvent
{
    public function __construct(
        public readonly string $shipmentId,
        public readonly string $orderId,
        public readonly string $trackingNumber,
        private readonly \DateTimeImmutable $occurredAt,
    ) {
    }

    public function aggregateId(): string
    {
        return $this->shipmentId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}

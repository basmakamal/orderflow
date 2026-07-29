<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping;

use Orderflow\Domain\Shared\RecordsEvents;
use Orderflow\Domain\Shipping\Event\ShipmentDelivered;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;
use Orderflow\Domain\Shipping\Event\ShipmentPrepared;
use Orderflow\Domain\Shipping\Exception\UnexpectedShipmentState;

final class Shipment
{
    use RecordsEvents;

    private function __construct(
        public readonly ShipmentId $id,
        public readonly string $orderId,
        public readonly DeliveryAddress $address,
        private ShipmentStatus $status,
        private ?string $trackingNumber = null,
    ) {
    }

    public static function prepare(
        ShipmentId $id,
        string $orderId,
        DeliveryAddress $address,
        \DateTimeImmutable $now,
    ): self {
        $shipment = new self($id, $orderId, $address, ShipmentStatus::Preparing);
        $shipment->recordThat(new ShipmentPrepared($id->value, $orderId, $now));

        return $shipment;
    }

    public static function reconstitute(
        ShipmentId $id,
        string $orderId,
        DeliveryAddress $address,
        ShipmentStatus $status,
        ?string $trackingNumber,
    ): self {
        return new self($id, $orderId, $address, $status, $trackingNumber);
    }

    public function dispatch(string $trackingNumber, \DateTimeImmutable $now): void
    {
        if (trim($trackingNumber) === '') {
            throw new \DomainException('Tracking number cannot be empty');
        }

        $this->moveTo(ShipmentStatus::Dispatched);
        $this->trackingNumber = $trackingNumber;
        $this->recordThat(new ShipmentDispatched($this->id->value, $this->orderId, $trackingNumber, $now));
    }

    public function markDelivered(\DateTimeImmutable $now): void
    {
        $this->moveTo(ShipmentStatus::Delivered);
        $this->recordThat(new ShipmentDelivered($this->id->value, $this->orderId, $now));
    }

    public function status(): ShipmentStatus
    {
        return $this->status;
    }

    public function trackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    private function moveTo(ShipmentStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw UnexpectedShipmentState::transition($this->id, $this->status, $next);
        }

        $this->status = $next;
    }
}

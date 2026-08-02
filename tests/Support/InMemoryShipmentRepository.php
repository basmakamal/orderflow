<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Domain\Shipping\Exception\ShipmentNotFound;
use Orderflow\Domain\Shipping\Shipment;
use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentRepository;

final class InMemoryShipmentRepository implements ShipmentRepository
{
    /** @var array<string, Shipment> */
    private array $shipments = [];

    public function get(ShipmentId $id): Shipment
    {
        $shipment = $this->shipments[$id->value] ?? throw ShipmentNotFound::withId($id->value);

        return clone $shipment;
    }

    public function byOrderId(string $orderId): Shipment
    {
        foreach ($this->shipments as $shipment) {
            if ($shipment->orderId === $orderId) {
                return clone $shipment;
            }
        }

        throw ShipmentNotFound::forOrder($orderId);
    }

    public function save(Shipment $shipment): void
    {
        $snapshot = clone $shipment;
        $snapshot->releaseEvents();

        $this->shipments[$shipment->id->value] = $snapshot;
    }
}

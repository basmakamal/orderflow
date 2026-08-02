<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Domain\Shipping\DeliveryAddress;
use Orderflow\Domain\Shipping\Exception\ShipmentNotFound;
use Orderflow\Domain\Shipping\Shipment;
use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentRepository;
use Orderflow\Domain\Shipping\ShipmentStatus;
use Orderflow\Infrastructure\Persistence\Eloquent\ShipmentRecord;

final class EloquentShipmentRepository implements ShipmentRepository
{
    public function get(ShipmentId $id): Shipment
    {
        $record = ShipmentRecord::find($id->value);

        if ($record === null) {
            throw ShipmentNotFound::withId($id->value);
        }

        return $this->toAggregate($record);
    }

    public function byOrderId(string $orderId): Shipment
    {
        $record = ShipmentRecord::where('order_id', $orderId)->first();

        if ($record === null) {
            throw ShipmentNotFound::forOrder($orderId);
        }

        return $this->toAggregate($record);
    }

    public function save(Shipment $shipment): void
    {
        ShipmentRecord::updateOrCreate(
            ['id' => $shipment->id->value],
            [
                'order_id' => $shipment->orderId,
                'address_line1' => $shipment->address->line1,
                'address_city' => $shipment->address->city,
                'address_country' => $shipment->address->country,
                'status' => $shipment->status()->value,
                'tracking_number' => $shipment->trackingNumber(),
            ],
        );
    }

    private function toAggregate(ShipmentRecord $record): Shipment
    {
        return Shipment::reconstitute(
            ShipmentId::fromString($record->id),
            $record->order_id,
            new DeliveryAddress($record->address_line1, $record->address_city, $record->address_country),
            ShipmentStatus::from($record->status),
            $record->tracking_number,
        );
    }
}

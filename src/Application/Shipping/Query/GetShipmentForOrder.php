<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping\Query;

use Orderflow\Domain\Shipping\ShipmentRepository;

final class GetShipmentForOrder
{
    public function __construct(
        private readonly ShipmentRepository $shipments,
    ) {}

    public function __invoke(string $orderId): ShipmentDetails
    {
        $shipment = $this->shipments->byOrderId($orderId);

        return new ShipmentDetails(
            $shipment->id->value,
            $shipment->orderId,
            $shipment->status()->value,
            $shipment->trackingNumber(),
            $shipment->address->line1,
            $shipment->address->city,
            $shipment->address->country,
        );
    }
}

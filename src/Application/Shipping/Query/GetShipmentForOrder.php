<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping\Query;

use Orderflow\Application\Order\Exception\OrderAccessDenied;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Shipping\ShipmentRepository;

final class GetShipmentForOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ShipmentRepository $shipments,
    ) {}

    public function __invoke(string $orderId, string $actingUserId): ShipmentDetails
    {
        $order = $this->orders->get(OrderId::fromString($orderId));

        if ($order->placedBy !== $actingUserId) {
            throw OrderAccessDenied::forOrder($orderId);
        }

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

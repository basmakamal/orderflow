<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping;

interface ShipmentRepository
{
    /**
     * @throws Exception\ShipmentNotFound
     */
    public function get(ShipmentId $id): Shipment;

    /**
     * @throws Exception\ShipmentNotFound
     */
    public function byOrderId(string $orderId): Shipment;

    public function save(Shipment $shipment): void;
}

<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping;

final class DispatchShipment
{
    public function __construct(
        public readonly string $shipmentId,
        public readonly string $trackingNumber,
    ) {}
}

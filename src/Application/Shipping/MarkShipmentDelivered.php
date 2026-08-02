<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping;

final class MarkShipmentDelivered
{
    public function __construct(
        public readonly string $shipmentId,
    ) {}
}

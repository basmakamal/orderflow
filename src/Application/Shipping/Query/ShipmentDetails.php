<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping\Query;

final class ShipmentDetails
{
    public function __construct(
        public readonly string $id,
        public readonly string $orderId,
        public readonly string $status,
        public readonly ?string $trackingNumber,
        public readonly string $addressLine1,
        public readonly string $city,
        public readonly string $country,
    ) {}
}

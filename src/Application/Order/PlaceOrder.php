<?php

declare(strict_types=1);

namespace Orderflow\Application\Order;

final class PlaceOrder
{
    /**
     * @param  list<array{sku: string, quantity: int, unit_price: int}>  $lines
     */
    public function __construct(
        public readonly string $userId,
        public readonly string $customerEmail,
        public readonly string $addressLine1,
        public readonly string $city,
        public readonly string $country,
        public readonly string $currency,
        public readonly array $lines,
    ) {}
}

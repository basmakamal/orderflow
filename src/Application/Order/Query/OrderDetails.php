<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

final class OrderDetails
{
    /**
     * @param  list<array{sku: string, quantity: int, unit_price: int, subtotal: int}>  $lines
     */
    public function __construct(
        public readonly string $id,
        public readonly string $customerEmail,
        public readonly string $status,
        public readonly array $lines,
        public readonly int $totalAmount,
        public readonly string $currency,
        public readonly string $placedAt,
        public readonly ?string $paymentReference,
        public readonly ?string $trackingNumber,
        public readonly ?string $cancellationReason,
    ) {}
}

<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order;

use Orderflow\Domain\Shared\Money;

final class OrderLine
{
    public function __construct(
        public readonly string $sku,
        public readonly int $quantity,
        public readonly Money $unitPrice,
    ) {
        if (trim($sku) === '') {
            throw new \DomainException('Order line SKU cannot be empty');
        }

        if ($quantity < 1) {
            throw new \DomainException('Order line quantity must be at least 1, got ' . $quantity);
        }
    }

    public function subtotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}

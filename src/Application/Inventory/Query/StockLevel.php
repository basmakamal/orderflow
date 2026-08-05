<?php

declare(strict_types=1);

namespace Orderflow\Application\Inventory\Query;

final class StockLevel
{
    public function __construct(
        public readonly string $sku,
        public readonly int $onHand,
        public readonly int $reserved,
    ) {}

    /**
     * @return array{sku: string, on_hand: int, reserved: int, available: int}
     */
    public function toArray(): array
    {
        return [
            'sku' => $this->sku,
            'on_hand' => $this->onHand,
            'reserved' => $this->reserved,
            'available' => $this->onHand - $this->reserved,
        ];
    }
}

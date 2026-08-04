<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

final class OrderSummary
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly int $totalAmount,
        public readonly string $currency,
        public readonly string $placedAt,
        public readonly ?string $trackingNumber,
    ) {}

    /**
     * @return array{id: string, status: string, total_amount: int, currency: string, placed_at: string, tracking_number: string|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total_amount' => $this->totalAmount,
            'currency' => $this->currency,
            'placed_at' => $this->placedAt,
            'tracking_number' => $this->trackingNumber,
        ];
    }
}

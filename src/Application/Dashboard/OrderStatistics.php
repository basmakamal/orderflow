<?php

declare(strict_types=1);

namespace Orderflow\Application\Dashboard;

final class OrderStatistics
{
    /**
     * @param  array<string, int>  $byStatus
     */
    public function __construct(
        public readonly int $total,
        public readonly array $byStatus,
    ) {}

    /**
     * @return array{total: int, by_status: array<string, int>}
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'by_status' => $this->byStatus,
        ];
    }
}

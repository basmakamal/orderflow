<?php

declare(strict_types=1);

namespace Orderflow\Application\Dashboard;

use Orderflow\Application\Inventory\Query\StockLevel;

interface Dashboard
{
    public function orderStatistics(): OrderStatistics;

    /**
     * Revenue per currency, in minor units. Only orders that have been
     * paid for (paid, shipped or completed) count.
     *
     * @return array<string, int>
     */
    public function revenueByCurrency(): array;

    /**
     * @return list<StockLevel>
     */
    public function lowStock(int $threshold): array;
}

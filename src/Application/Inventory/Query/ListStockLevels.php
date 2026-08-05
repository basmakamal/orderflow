<?php

declare(strict_types=1);

namespace Orderflow\Application\Inventory\Query;

use Orderflow\Domain\Inventory\Exception\StockItemNotFound;

interface ListStockLevels
{
    /**
     * @return list<StockLevel>
     */
    public function all(): array;

    /**
     * @throws StockItemNotFound
     */
    public function bySku(string $sku): StockLevel;
}

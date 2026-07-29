<?php

declare(strict_types=1);

namespace Orderflow\Domain\Inventory;

interface StockRepository
{
    /**
     * @throws Exception\StockItemNotFound
     */
    public function bySku(string $sku): StockItem;

    public function save(StockItem $item): void;
}

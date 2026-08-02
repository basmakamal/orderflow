<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Domain\Inventory\Exception\StockItemNotFound;
use Orderflow\Domain\Inventory\StockItem;
use Orderflow\Domain\Inventory\StockRepository;

final class InMemoryStockRepository implements StockRepository
{
    /** @var array<string, StockItem> */
    private array $items = [];

    public function bySku(string $sku): StockItem
    {
        $item = $this->items[$sku] ?? throw StockItemNotFound::forSku($sku);

        return clone $item;
    }

    public function save(StockItem $item): void
    {
        $snapshot = clone $item;
        $snapshot->releaseEvents();

        $this->items[$item->sku] = $snapshot;
    }
}

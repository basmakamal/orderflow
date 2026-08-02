<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Domain\Inventory\Exception\StockItemNotFound;
use Orderflow\Domain\Inventory\StockItem;
use Orderflow\Domain\Inventory\StockRepository;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;

final class EloquentStockRepository implements StockRepository
{
    public function bySku(string $sku): StockItem
    {
        $record = StockItemRecord::find($sku);

        if ($record === null) {
            throw StockItemNotFound::forSku($sku);
        }

        return StockItem::reconstitute($sku, (int) $record->on_hand, (int) $record->reserved);
    }

    public function save(StockItem $item): void
    {
        StockItemRecord::updateOrCreate(
            ['sku' => $item->sku],
            ['on_hand' => $item->onHand(), 'reserved' => $item->reserved()],
        );
    }
}

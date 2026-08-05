<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Application\Inventory\Query\ListStockLevels;
use Orderflow\Application\Inventory\Query\StockLevel;
use Orderflow\Domain\Inventory\Exception\StockItemNotFound;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;

final class EloquentStockLevels implements ListStockLevels
{
    public function all(): array
    {
        return array_values(StockItemRecord::query()
            ->orderBy('sku')
            ->get()
            ->map(fn (StockItemRecord $record): StockLevel => $this->toLevel($record))
            ->all());
    }

    public function bySku(string $sku): StockLevel
    {
        $record = StockItemRecord::find($sku);

        if ($record === null) {
            throw StockItemNotFound::forSku($sku);
        }

        return $this->toLevel($record);
    }

    private function toLevel(StockItemRecord $record): StockLevel
    {
        return new StockLevel($record->sku, $record->on_hand, $record->reserved);
    }
}

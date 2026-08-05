<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Application\Dashboard\Dashboard;
use Orderflow\Application\Dashboard\OrderStatistics;
use Orderflow\Application\Inventory\Query\StockLevel;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderLineRecord;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderRecord;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;

final class EloquentDashboard implements Dashboard
{
    private const PAID_STATUSES = ['paid', 'shipped', 'completed'];

    public function orderStatistics(): OrderStatistics
    {
        $byStatus = OrderRecord::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();

        return new OrderStatistics(array_sum($byStatus), $byStatus);
    }

    public function revenueByCurrency(): array
    {
        return OrderLineRecord::query()
            ->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->whereIn('orders.status', self::PAID_STATUSES)
            ->selectRaw('orders.currency, sum(order_lines.quantity * order_lines.unit_price) as revenue')
            ->groupBy('orders.currency')
            ->pluck('revenue', 'currency')
            ->map(fn ($amount): int => (int) $amount)
            ->all();
    }

    public function lowStock(int $threshold): array
    {
        return array_values(StockItemRecord::query()
            ->orderBy('sku')
            ->get()
            ->filter(fn (StockItemRecord $record): bool => $record->on_hand - $record->reserved <= $threshold)
            ->map(fn (StockItemRecord $record): StockLevel => new StockLevel(
                $record->sku,
                $record->on_hand,
                $record->reserved,
            ))
            ->all());
    }
}

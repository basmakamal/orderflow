<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Application\Order\Query\ListMyOrders;
use Orderflow\Application\Order\Query\OrderPage;
use Orderflow\Application\Order\Query\OrderSummary;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderLineRecord;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderRecord;

final class EloquentOrderList implements ListMyOrders
{
    public function __invoke(string $userId, ?string $status, int $page, int $perPage): OrderPage
    {
        $query = OrderRecord::query()
            ->where('user_id', (int) $userId)
            ->when($status !== null, fn ($q) => $q->where('status', $status));

        $total = (clone $query)->count();

        $records = $query
            ->with('lines')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get();

        $items = $records->map(fn (OrderRecord $record): OrderSummary => new OrderSummary(
            $record->id,
            $record->status,
            $record->lines->sum(
                fn (OrderLineRecord $line): int => $line->quantity * $line->unit_price,
            ),
            $record->currency,
            $record->placed_at->toAtomString(),
            $record->tracking_number,
        ))->values()->all();

        return new OrderPage(array_values($items), $total, $page, $perPage);
    }
}

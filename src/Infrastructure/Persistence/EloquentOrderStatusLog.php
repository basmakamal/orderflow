<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Application\Order\Timeline\OrderStatusLog;
use Orderflow\Application\Order\Timeline\TimelineEntry;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderStatusLogRecord;

final class EloquentOrderStatusLog implements OrderStatusLog
{
    public function append(string $orderId, string $status, ?string $detail, \DateTimeImmutable $occurredAt): void
    {
        OrderStatusLogRecord::create([
            'order_id' => $orderId,
            'status' => $status,
            'detail' => $detail,
            'occurred_at' => $occurredAt,
        ]);
    }

    public function entriesFor(string $orderId): array
    {
        return array_values(OrderStatusLogRecord::query()
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get()
            ->map(fn (OrderStatusLogRecord $record): TimelineEntry => new TimelineEntry(
                $record->status,
                $record->detail,
                $record->occurred_at->toAtomString(),
            ))
            ->all());
    }
}

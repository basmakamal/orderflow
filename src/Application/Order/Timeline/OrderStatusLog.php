<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Timeline;

interface OrderStatusLog
{
    public function append(string $orderId, string $status, ?string $detail, \DateTimeImmutable $occurredAt): void;

    /**
     * @return list<TimelineEntry>
     */
    public function entriesFor(string $orderId): array;
}

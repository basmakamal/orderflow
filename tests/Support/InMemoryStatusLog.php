<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Application\Order\Timeline\OrderStatusLog;
use Orderflow\Application\Order\Timeline\TimelineEntry;

final class InMemoryStatusLog implements OrderStatusLog
{
    /** @var array<string, list<TimelineEntry>> */
    private array $entries = [];

    public function append(string $orderId, string $status, ?string $detail, \DateTimeImmutable $occurredAt): void
    {
        $this->entries[$orderId][] = new TimelineEntry(
            $status,
            $detail,
            $occurredAt->format(\DateTimeInterface::ATOM),
        );
    }

    public function entriesFor(string $orderId): array
    {
        return $this->entries[$orderId] ?? [];
    }
}

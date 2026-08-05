<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

use Orderflow\Application\Order\Exception\OrderAccessDenied;
use Orderflow\Application\Order\Timeline\OrderStatusLog;
use Orderflow\Application\Order\Timeline\TimelineEntry;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;

final class GetOrderTimeline
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusLog $log,
    ) {}

    /**
     * @return list<TimelineEntry>
     */
    public function __invoke(string $orderId, string $actingUserId): array
    {
        $order = $this->orders->get(OrderId::fromString($orderId));

        if ($order->placedBy !== $actingUserId) {
            throw OrderAccessDenied::forOrder($orderId);
        }

        return $this->log->entriesFor($orderId);
    }
}

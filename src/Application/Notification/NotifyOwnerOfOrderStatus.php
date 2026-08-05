<?php

declare(strict_types=1);

namespace Orderflow\Application\Notification;

use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderShipped;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;

final class NotifyOwnerOfOrderStatus
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly CustomerNotifier $notifier,
    ) {}

    public function __invoke(OrderShipped|OrderCancelled $event): void
    {
        $order = $this->orders->get(OrderId::fromString($event->orderId));

        match ($event::class) {
            OrderShipped::class => $this->notifier->orderShipped(
                $order->placedBy,
                $event->orderId,
                $event->trackingNumber,
            ),
            OrderCancelled::class => $this->notifier->orderCancelled(
                $order->placedBy,
                $event->orderId,
                $event->reason,
            ),
        };
    }
}

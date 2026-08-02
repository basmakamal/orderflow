<?php

declare(strict_types=1);

namespace Orderflow\Application\Order;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;

final class MarkOrderShipped
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(ShipmentDispatched $event): void
    {
        $this->transaction->transactional(function () use ($event): void {
            $order = $this->orders->get(OrderId::fromString($event->orderId));
            $order->markShipped($event->trackingNumber, $this->clock->now());

            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }
}

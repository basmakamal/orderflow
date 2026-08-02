<?php

declare(strict_types=1);

namespace Orderflow\Application\Inventory;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Inventory\StockRepository;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;

final class CommitStockForOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly StockRepository $stock,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(ShipmentDispatched $event): void
    {
        $this->transaction->transactional(function () use ($event): void {
            $order = $this->orders->get(OrderId::fromString($event->orderId));
            $now = $this->clock->now();
            $quantities = [];

            foreach ($order->lines() as $line) {
                $quantities[$line->sku] = ($quantities[$line->sku] ?? 0) + $line->quantity;
            }

            foreach ($quantities as $sku => $quantity) {
                $item = $this->stock->bySku($sku);
                $item->commit($quantity, $event->orderId, $now);

                $this->stock->save($item);
                $this->events->publish(...$item->releaseEvents());
            }
        });
    }
}

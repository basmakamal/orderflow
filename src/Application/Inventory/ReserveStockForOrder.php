<?php

declare(strict_types=1);

namespace Orderflow\Application\Inventory;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Inventory\Exception\InsufficientStock;
use Orderflow\Domain\Inventory\Exception\StockItemNotFound;
use Orderflow\Domain\Inventory\StockRepository;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;

/**
 * Reacts to OrderPlaced: reserves every line, then confirms the order.
 * Reservations happen on in-memory aggregates and are only persisted once
 * all lines fit, so a partial failure needs no compensation — the order is
 * cancelled and the loaded items are simply discarded.
 */
final class ReserveStockForOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly StockRepository $stock,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(OrderPlaced $event): void
    {
        $this->transaction->transactional(function () use ($event): void {
            $order = $this->orders->get(OrderId::fromString($event->orderId));
            $now = $this->clock->now();
            $items = [];

            try {
                foreach ($this->quantitiesBySku($event) as $sku => $quantity) {
                    $item = $this->stock->bySku($sku);
                    $item->reserve($quantity, $event->orderId, $now);
                    $items[] = $item;
                }

                $order->confirm($now);

                foreach ($items as $item) {
                    $this->stock->save($item);
                    $this->events->publish(...$item->releaseEvents());
                }
            } catch (InsufficientStock|StockItemNotFound $e) {
                $order->cancel($e->getMessage(), $now);
            }

            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }

    /**
     * @return array<string, int>
     */
    private function quantitiesBySku(OrderPlaced $event): array
    {
        $quantities = [];

        foreach ($event->lines as $line) {
            $quantities[$line['sku']] = ($quantities[$line['sku']] ?? 0) + $line['quantity'];
        }

        return $quantities;
    }
}

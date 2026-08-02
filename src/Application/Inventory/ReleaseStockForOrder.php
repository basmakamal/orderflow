<?php

declare(strict_types=1);

namespace Orderflow\Application\Inventory;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Inventory\StockRepository;
use Orderflow\Domain\Order\Event\OrderCancelled;

final class ReleaseStockForOrder
{
    public function __construct(
        private readonly StockRepository $stock,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(OrderCancelled $event): void
    {
        if (! $event->stockWasReserved) {
            return;
        }

        $this->transaction->transactional(function () use ($event): void {
            $now = $this->clock->now();
            $quantities = [];

            foreach ($event->lines as $line) {
                $quantities[$line['sku']] = ($quantities[$line['sku']] ?? 0) + $line['quantity'];
            }

            foreach ($quantities as $sku => $quantity) {
                $item = $this->stock->bySku($sku);
                $item->release($quantity, $event->orderId, $now);

                $this->stock->save($item);
                $this->events->publish(...$item->releaseEvents());
            }
        });
    }
}

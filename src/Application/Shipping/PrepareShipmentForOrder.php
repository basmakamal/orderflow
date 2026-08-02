<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Shipping\DeliveryAddress;
use Orderflow\Domain\Shipping\Shipment;
use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentRepository;

final class PrepareShipmentForOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ShipmentRepository $shipments,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(OrderPaid $event): void
    {
        $this->transaction->transactional(function () use ($event): void {
            $order = $this->orders->get(OrderId::fromString($event->orderId));

            $shipment = Shipment::prepare(
                ShipmentId::generate(),
                $event->orderId,
                new DeliveryAddress(
                    $order->shipTo->line1,
                    $order->shipTo->city,
                    $order->shipTo->country,
                ),
                $this->clock->now(),
            );

            $this->shipments->save($shipment);
            $this->events->publish(...$shipment->releaseEvents());
        });
    }
}

<?php

declare(strict_types=1);

namespace Orderflow\Application\Shipping;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentRepository;

final class MarkShipmentDeliveredHandler
{
    public function __construct(
        private readonly ShipmentRepository $shipments,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(MarkShipmentDelivered $command): void
    {
        $this->transaction->transactional(function () use ($command): void {
            $shipment = $this->shipments->get(ShipmentId::fromString($command->shipmentId));
            $shipment->markDelivered($this->clock->now());

            $this->shipments->save($shipment);
            $this->events->publish(...$shipment->releaseEvents());
        });
    }
}

<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Timeline;

use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderCompleted;
use Orderflow\Domain\Order\Event\OrderConfirmed;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\Event\OrderShipped;

final class RecordOrderStatusChange
{
    public function __construct(
        private readonly OrderStatusLog $log,
    ) {}

    public function __invoke(
        OrderPlaced|OrderConfirmed|OrderPaid|OrderShipped|OrderCompleted|OrderCancelled $event,
    ): void {
        [$status, $detail] = match ($event::class) {
            OrderPlaced::class => ['placed', null],
            OrderConfirmed::class => ['confirmed', null],
            OrderPaid::class => ['paid', $event->paymentReference],
            OrderShipped::class => ['shipped', $event->trackingNumber],
            OrderCompleted::class => ['completed', null],
            OrderCancelled::class => ['cancelled', $event->reason],
        };

        $this->log->append($event->aggregateId(), $status, $detail, $event->occurredAt());
    }
}

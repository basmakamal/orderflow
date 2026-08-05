<?php

declare(strict_types=1);

namespace Orderflow\Application\Order;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;

final class ConfirmOrderPaymentHandler
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(ConfirmOrderPayment $command): void
    {
        $this->transaction->transactional(function () use ($command): void {
            $order = $this->orders->get(OrderId::fromString($command->orderId));

            if ($order->placedBy !== $command->actingUserId) {
                throw Exception\OrderAccessDenied::forOrder($command->orderId);
            }

            $order->markPaid($command->paymentReference, $this->clock->now());

            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }
}

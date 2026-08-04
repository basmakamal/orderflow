<?php

declare(strict_types=1);

namespace Orderflow\Application\Order;

use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Domain\Order\Order;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderLine;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Order\ShippingAddress;
use Orderflow\Domain\Shared\Money;

final class PlaceOrderHandler
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly EventBus $events,
        private readonly Clock $clock,
        private readonly TransactionBoundary $transaction,
    ) {}

    public function __invoke(PlaceOrder $command): string
    {
        $lines = array_map(
            fn (array $line): OrderLine => new OrderLine(
                $line['sku'],
                $line['quantity'],
                Money::fromMinorUnits($line['unit_price'], $command->currency),
            ),
            $command->lines,
        );

        $order = Order::place(
            OrderId::generate(),
            $command->customerEmail,
            $command->userId,
            new ShippingAddress($command->addressLine1, $command->city, $command->country),
            $lines,
            $this->clock->now(),
        );

        return $this->transaction->transactional(function () use ($order): string {
            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());

            return $order->id->value;
        });
    }
}

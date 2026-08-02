<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Domain\Order\Exception\OrderNotFound;
use Orderflow\Domain\Order\Order;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderRepository;

final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<string, Order> */
    private array $orders = [];

    public function get(OrderId $id): Order
    {
        $order = $this->orders[$id->value] ?? throw OrderNotFound::withId($id);

        return clone $order;
    }

    public function save(Order $order): void
    {
        // Store a snapshot, the way a real repository would rehydrate one:
        // detached from the caller's instance and with no pending events.
        $snapshot = clone $order;
        $snapshot->releaseEvents();

        $this->orders[$order->id->value] = $snapshot;
    }
}

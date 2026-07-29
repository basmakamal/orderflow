<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order;

interface OrderRepository
{
    /**
     * @throws Exception\OrderNotFound
     */
    public function get(OrderId $id): Order;

    public function save(Order $order): void;
}

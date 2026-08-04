<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

final class OrderPage
{
    /**
     * @param  list<OrderSummary>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {}
}

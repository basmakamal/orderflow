<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

interface ListMyOrders
{
    public function __invoke(string $userId, ?string $status, int $page, int $perPage): OrderPage;
}

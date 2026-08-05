<?php

declare(strict_types=1);

namespace Orderflow\Application\Notification;

interface CustomerNotifier
{
    public function orderShipped(string $userId, string $orderId, string $trackingNumber): void;

    public function orderCancelled(string $userId, string $orderId, string $reason): void;
}

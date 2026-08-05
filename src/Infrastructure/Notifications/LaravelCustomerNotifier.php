<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Notifications;

use App\Models\User;
use Orderflow\Application\Notification\CustomerNotifier;

final class LaravelCustomerNotifier implements CustomerNotifier
{
    public function orderShipped(string $userId, string $orderId, string $trackingNumber): void
    {
        User::find((int) $userId)?->notify(new OrderShippedNotification($orderId, $trackingNumber));
    }

    public function orderCancelled(string $userId, string $orderId, string $reason): void
    {
        User::find((int) $userId)?->notify(new OrderCancelledNotification($orderId, $reason));
    }
}

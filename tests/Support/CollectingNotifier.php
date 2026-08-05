<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Application\Notification\CustomerNotifier;

final class CollectingNotifier implements CustomerNotifier
{
    /** @var list<array{kind: string, user_id: string, order_id: string, detail: string}> */
    public array $sent = [];

    public function orderShipped(string $userId, string $orderId, string $trackingNumber): void
    {
        $this->sent[] = [
            'kind' => 'order_shipped',
            'user_id' => $userId,
            'order_id' => $orderId,
            'detail' => $trackingNumber,
        ];
    }

    public function orderCancelled(string $userId, string $orderId, string $reason): void
    {
        $this->sent[] = [
            'kind' => 'order_cancelled',
            'user_id' => $userId,
            'order_id' => $orderId,
            'detail' => $reason,
        ];
    }
}

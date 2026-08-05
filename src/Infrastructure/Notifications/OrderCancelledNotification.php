<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Notifications;

use Illuminate\Notifications\Notification;

final class OrderCancelledNotification extends Notification
{
    public function __construct(
        private readonly string $orderId,
        private readonly string $reason,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, order_id: string, reason: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order_cancelled',
            'order_id' => $this->orderId,
            'reason' => $this->reason,
        ];
    }
}

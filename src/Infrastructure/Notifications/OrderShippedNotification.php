<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Notifications;

use Illuminate\Notifications\Notification;

final class OrderShippedNotification extends Notification
{
    public function __construct(
        private readonly string $orderId,
        private readonly string $trackingNumber,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, order_id: string, tracking_number: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order_shipped',
            'order_id' => $this->orderId,
            'tracking_number' => $this->trackingNumber,
        ];
    }
}

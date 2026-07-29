<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping;

enum ShipmentStatus: string
{
    case Preparing = 'preparing';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Preparing => $next === self::Dispatched,
            self::Dispatched => $next === self::Delivered,
            self::Delivered => false,
        };
    }
}

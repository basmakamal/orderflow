<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping\Exception;

final class ShipmentNotFound extends \RuntimeException
{
    public static function withId(string $id): self
    {
        return new self('No shipment found with id ' . $id);
    }

    public static function forOrder(string $orderId): self
    {
        return new self('No shipment found for order ' . $orderId);
    }
}

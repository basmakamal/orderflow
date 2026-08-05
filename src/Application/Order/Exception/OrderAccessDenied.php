<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Exception;

final class OrderAccessDenied extends \RuntimeException
{
    public static function forOrder(string $orderId): self
    {
        return new self('Order '.$orderId.' does not belong to the requesting user');
    }
}

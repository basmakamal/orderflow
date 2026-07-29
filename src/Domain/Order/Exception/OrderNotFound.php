<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order\Exception;

use Orderflow\Domain\Order\OrderId;

final class OrderNotFound extends \RuntimeException
{
    public static function withId(OrderId $id): self
    {
        return new self('No order found with id ' . $id->value);
    }
}

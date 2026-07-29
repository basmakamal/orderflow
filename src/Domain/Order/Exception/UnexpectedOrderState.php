<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order\Exception;

use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderStatus;

final class UnexpectedOrderState extends \DomainException
{
    public static function transition(OrderId $id, OrderStatus $from, OrderStatus $to): self
    {
        return new self(sprintf(
            'Order %s cannot move from %s to %s',
            $id->value,
            $from->value,
            $to->value,
        ));
    }
}

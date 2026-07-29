<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping\Exception;

use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentStatus;

final class UnexpectedShipmentState extends \DomainException
{
    public static function transition(ShipmentId $id, ShipmentStatus $from, ShipmentStatus $to): self
    {
        return new self(sprintf(
            'Shipment %s cannot move from %s to %s',
            $id->value,
            $from->value,
            $to->value,
        ));
    }
}

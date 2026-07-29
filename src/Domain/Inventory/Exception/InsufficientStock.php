<?php

declare(strict_types=1);

namespace Orderflow\Domain\Inventory\Exception;

final class InsufficientStock extends \DomainException
{
    public static function forSku(string $sku, int $requested, int $available): self
    {
        return new self(sprintf(
            'Requested %d of "%s" but only %d available',
            $requested,
            $sku,
            $available,
        ));
    }
}

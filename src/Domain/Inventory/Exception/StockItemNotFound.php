<?php

declare(strict_types=1);

namespace Orderflow\Domain\Inventory\Exception;

final class StockItemNotFound extends \RuntimeException
{
    public static function forSku(string $sku): self
    {
        return new self('No stock item registered for SKU "' . $sku . '"');
    }
}

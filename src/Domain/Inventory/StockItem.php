<?php

declare(strict_types=1);

namespace Orderflow\Domain\Inventory;

use Orderflow\Domain\Inventory\Event\StockCommitted;
use Orderflow\Domain\Inventory\Event\StockReleased;
use Orderflow\Domain\Inventory\Event\StockReserved;
use Orderflow\Domain\Inventory\Exception\InsufficientStock;
use Orderflow\Domain\Shared\RecordsEvents;

final class StockItem
{
    use RecordsEvents;

    private function __construct(
        public readonly string $sku,
        private int $onHand,
        private int $reserved,
    ) {
    }

    public static function register(string $sku, int $initialQuantity): self
    {
        if (trim($sku) === '') {
            throw new \DomainException('SKU cannot be empty');
        }

        if ($initialQuantity < 0) {
            throw new \DomainException('Initial stock cannot be negative');
        }

        return new self($sku, $initialQuantity, 0);
    }

    public static function reconstitute(string $sku, int $onHand, int $reserved): self
    {
        return new self($sku, $onHand, $reserved);
    }

    public function reserve(int $quantity, string $orderId, \DateTimeImmutable $now): void
    {
        $this->assertPositive($quantity);

        if ($quantity > $this->available()) {
            throw InsufficientStock::forSku($this->sku, $quantity, $this->available());
        }

        $this->reserved += $quantity;
        $this->recordThat(new StockReserved($this->sku, $quantity, $orderId, $now));
    }

    public function release(int $quantity, string $orderId, \DateTimeImmutable $now): void
    {
        $this->assertPositive($quantity);

        if ($quantity > $this->reserved) {
            throw new \DomainException(sprintf(
                'Cannot release %d of "%s"; only %d reserved',
                $quantity,
                $this->sku,
                $this->reserved,
            ));
        }

        $this->reserved -= $quantity;
        $this->recordThat(new StockReleased($this->sku, $quantity, $orderId, $now));
    }

    public function commit(int $quantity, string $orderId, \DateTimeImmutable $now): void
    {
        $this->assertPositive($quantity);

        if ($quantity > $this->reserved) {
            throw new \DomainException(sprintf(
                'Cannot commit %d of "%s"; only %d reserved',
                $quantity,
                $this->sku,
                $this->reserved,
            ));
        }

        $this->reserved -= $quantity;
        $this->onHand -= $quantity;
        $this->recordThat(new StockCommitted($this->sku, $quantity, $orderId, $now));
    }

    public function replenish(int $quantity): void
    {
        $this->assertPositive($quantity);
        $this->onHand += $quantity;
    }

    public function onHand(): int
    {
        return $this->onHand;
    }

    public function reserved(): int
    {
        return $this->reserved;
    }

    public function available(): int
    {
        return $this->onHand - $this->reserved;
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \DomainException('Quantity must be at least 1, got ' . $quantity);
        }
    }
}

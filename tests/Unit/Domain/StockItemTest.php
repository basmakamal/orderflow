<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use Orderflow\Domain\Inventory\Event\StockReserved;
use Orderflow\Domain\Inventory\Exception\InsufficientStock;
use Orderflow\Domain\Inventory\StockItem;
use PHPUnit\Framework\TestCase;

final class StockItemTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-03-01 09:00:00');
    }

    public function test_reserving_reduces_availability_but_not_on_hand(): void
    {
        $item = StockItem::register('KB-100', 10);

        $item->reserve(4, 'order-1', $this->now);

        self::assertSame(10, $item->onHand());
        self::assertSame(4, $item->reserved());
        self::assertSame(6, $item->available());

        $events = $item->releaseEvents();

        self::assertInstanceOf(StockReserved::class, $events[0]);
        self::assertSame('order-1', $events[0]->orderId);
    }

    public function test_cannot_reserve_more_than_available(): void
    {
        $item = StockItem::register('KB-100', 10);
        $item->reserve(8, 'order-1', $this->now);

        $this->expectException(InsufficientStock::class);

        $item->reserve(3, 'order-2', $this->now);
    }

    public function test_release_returns_reserved_stock_to_the_pool(): void
    {
        $item = StockItem::register('KB-100', 10);
        $item->reserve(4, 'order-1', $this->now);

        $item->release(4, 'order-1', $this->now);

        self::assertSame(10, $item->available());
        self::assertSame(0, $item->reserved());
    }

    public function test_cannot_release_more_than_reserved(): void
    {
        $item = StockItem::register('KB-100', 10);
        $item->reserve(2, 'order-1', $this->now);

        $this->expectException(\DomainException::class);

        $item->release(3, 'order-1', $this->now);
    }

    public function test_commit_removes_stock_permanently(): void
    {
        $item = StockItem::register('KB-100', 10);
        $item->reserve(4, 'order-1', $this->now);

        $item->commit(4, 'order-1', $this->now);

        self::assertSame(6, $item->onHand());
        self::assertSame(0, $item->reserved());
        self::assertSame(6, $item->available());
    }

    public function test_replenish_adds_to_on_hand(): void
    {
        $item = StockItem::register('KB-100', 2);

        $item->replenish(5);

        self::assertSame(7, $item->available());
    }

    public function test_rejects_negative_initial_stock(): void
    {
        $this->expectException(\DomainException::class);

        StockItem::register('KB-100', -1);
    }
}

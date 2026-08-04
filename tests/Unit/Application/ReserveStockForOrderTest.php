<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use Orderflow\Application\Inventory\ReserveStockForOrder;
use Orderflow\Application\Order\PlaceOrder;
use Orderflow\Application\Order\PlaceOrderHandler;
use Orderflow\Domain\Inventory\StockItem;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderStatus;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryOrderRepository;
use Tests\Support\InMemoryStockRepository;
use Tests\Support\NoTransaction;
use Tests\Support\RoutingEventBus;

final class ReserveStockForOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private InMemoryStockRepository $stock;

    private RoutingEventBus $bus;

    private ReserveStockForOrder $listener;

    private PlaceOrderHandler $placeOrder;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository;
        $this->stock = new InMemoryStockRepository;
        $this->bus = new RoutingEventBus;
        $clock = new FixedClock;
        $transaction = new NoTransaction;

        $this->listener = new ReserveStockForOrder(
            $this->orders,
            $this->stock,
            $this->bus,
            $clock,
            $transaction,
        );
        $this->placeOrder = new PlaceOrderHandler($this->orders, $this->bus, $clock, $transaction);
    }

    public function test_reserves_stock_and_confirms_the_order(): void
    {
        $this->stock->save(StockItem::register('KB-100', 10));
        $orderId = $this->place([['sku' => 'KB-100', 'quantity' => 3, 'unit_price' => 1000]]);

        ($this->listener)($this->placedEvent());

        self::assertSame(OrderStatus::Confirmed, $this->orders->get(OrderId::fromString($orderId))->status());
        self::assertSame(3, $this->stock->bySku('KB-100')->reserved());
        self::assertSame(7, $this->stock->bySku('KB-100')->available());
    }

    public function test_insufficient_stock_cancels_the_order_without_reserving_anything(): void
    {
        $this->stock->save(StockItem::register('KB-100', 10));
        $this->stock->save(StockItem::register('MS-200', 1));
        $orderId = $this->place([
            ['sku' => 'KB-100', 'quantity' => 3, 'unit_price' => 1000],
            ['sku' => 'MS-200', 'quantity' => 2, 'unit_price' => 500],
        ]);

        ($this->listener)($this->placedEvent());

        $order = $this->orders->get(OrderId::fromString($orderId));

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertStringContainsString('MS-200', (string) $order->cancellationReason());
        self::assertSame(0, $this->stock->bySku('KB-100')->reserved());
        self::assertSame(0, $this->stock->bySku('MS-200')->reserved());
    }

    public function test_unknown_sku_cancels_the_order(): void
    {
        $orderId = $this->place([['sku' => 'GONE-1', 'quantity' => 1, 'unit_price' => 1000]]);

        ($this->listener)($this->placedEvent());

        $order = $this->orders->get(OrderId::fromString($orderId));

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertStringContainsString('GONE-1', (string) $order->cancellationReason());
    }

    public function test_lines_with_the_same_sku_are_reserved_as_one_quantity(): void
    {
        $this->stock->save(StockItem::register('KB-100', 7));
        $this->place([
            ['sku' => 'KB-100', 'quantity' => 3, 'unit_price' => 1000],
            ['sku' => 'KB-100', 'quantity' => 4, 'unit_price' => 900],
        ]);

        ($this->listener)($this->placedEvent());

        self::assertSame(7, $this->stock->bySku('KB-100')->reserved());
        self::assertSame(0, $this->stock->bySku('KB-100')->available());
    }

    /**
     * @param  list<array{sku: string, quantity: int, unit_price: int}>  $lines
     */
    private function place(array $lines): string
    {
        return ($this->placeOrder)(new PlaceOrder(
            '7',
            'customer@example.com',
            'King Fahd Rd',
            'Riyadh',
            'SA',
            'SAR',
            $lines,
        ));
    }

    private function placedEvent(): OrderPlaced
    {
        $events = $this->bus->publishedOfType(OrderPlaced::class);
        self::assertNotSame([], $events);
        self::assertInstanceOf(OrderPlaced::class, $events[0]);

        return $events[0];
    }
}

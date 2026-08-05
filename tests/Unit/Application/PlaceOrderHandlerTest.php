<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use Orderflow\Application\Order\PlaceOrder;
use Orderflow\Application\Order\PlaceOrderHandler;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderStatus;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryOrderRepository;
use Tests\Support\NoTransaction;
use Tests\Support\RoutingEventBus;

final class PlaceOrderHandlerTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private RoutingEventBus $bus;

    private PlaceOrderHandler $handler;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository;
        $this->bus = new RoutingEventBus;
        $this->handler = new PlaceOrderHandler(
            $this->orders,
            $this->bus,
            new FixedClock,
            new NoTransaction,
        );
    }

    public function test_places_an_order_and_publishes_the_event(): void
    {
        $orderId = ($this->handler)($this->command());

        $order = $this->orders->get(OrderId::fromString($orderId));

        self::assertSame(OrderStatus::Placed, $order->status());
        self::assertSame(11000, $order->total()->amount);
        self::assertSame('Riyadh', $order->shipTo->city);

        $events = $this->bus->publishedOfType(OrderPlaced::class);

        self::assertCount(1, $events);
        self::assertSame($orderId, $events[0]->aggregateId());
    }

    public function test_domain_validation_bubbles_up(): void
    {
        $this->expectException(\DomainException::class);

        ($this->handler)(new PlaceOrder(
            '7',
            'customer@example.com',
            'King Fahd Rd',
            'Riyadh',
            'SA',
            'SAR',
            [],
        ));
    }

    private function command(): PlaceOrder
    {
        return new PlaceOrder(
            '7',
            'customer@example.com',
            'King Fahd Rd',
            'Riyadh',
            'SA',
            'SAR',
            [
                ['sku' => 'KB-100', 'quantity' => 2, 'unit_price' => 3000],
                ['sku' => 'MS-200', 'quantity' => 1, 'unit_price' => 5000],
            ],
        );
    }
}

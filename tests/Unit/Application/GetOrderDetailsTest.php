<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use Orderflow\Application\Order\PlaceOrder;
use Orderflow\Application\Order\PlaceOrderHandler;
use Orderflow\Application\Order\Query\GetOrderDetails;
use Orderflow\Domain\Order\Exception\OrderNotFound;
use Orderflow\Domain\Order\OrderId;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryOrderRepository;
use Tests\Support\NoTransaction;
use Tests\Support\RoutingEventBus;

final class GetOrderDetailsTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private GetOrderDetails $query;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository;
        $this->query = new GetOrderDetails($this->orders);
    }

    public function test_maps_the_aggregate_to_a_flat_dto(): void
    {
        $handler = new PlaceOrderHandler(
            $this->orders,
            new RoutingEventBus,
            new FixedClock,
            new NoTransaction,
        );

        $orderId = $handler(new PlaceOrder(
            '7',
            'customer@example.com',
            'King Fahd Rd',
            'Riyadh',
            'SA',
            'SAR',
            [['sku' => 'KB-100', 'quantity' => 2, 'unit_price' => 3000]],
        ));

        $details = ($this->query)($orderId, '7');

        self::assertSame($orderId, $details->id);
        self::assertSame('placed', $details->status);
        self::assertSame(6000, $details->totalAmount);
        self::assertSame('SAR', $details->currency);
        self::assertSame(
            [['sku' => 'KB-100', 'quantity' => 2, 'unit_price' => 3000, 'subtotal' => 6000]],
            $details->lines,
        );
        self::assertNull($details->paymentReference);
    }

    public function test_unknown_order_throws(): void
    {
        $this->expectException(OrderNotFound::class);

        ($this->query)(OrderId::generate()->value, '7');
    }
}

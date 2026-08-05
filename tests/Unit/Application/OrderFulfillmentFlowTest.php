<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use Orderflow\Application\Inventory\CommitStockForOrder;
use Orderflow\Application\Inventory\ReleaseStockForOrder;
use Orderflow\Application\Inventory\ReserveStockForOrder;
use Orderflow\Application\Notification\NotifyOwnerOfOrderStatus;
use Orderflow\Application\Order\CancelOrder;
use Orderflow\Application\Order\CancelOrderHandler;
use Orderflow\Application\Order\CompleteOrder;
use Orderflow\Application\Order\ConfirmOrderPayment;
use Orderflow\Application\Order\ConfirmOrderPaymentHandler;
use Orderflow\Application\Order\Exception\OrderAccessDenied;
use Orderflow\Application\Order\MarkOrderShipped;
use Orderflow\Application\Order\PlaceOrder;
use Orderflow\Application\Order\PlaceOrderHandler;
use Orderflow\Application\Order\Timeline\RecordOrderStatusChange;
use Orderflow\Application\Order\Timeline\TimelineEntry;
use Orderflow\Application\Shipping\DispatchShipment;
use Orderflow\Application\Shipping\DispatchShipmentHandler;
use Orderflow\Application\Shipping\MarkShipmentDelivered;
use Orderflow\Application\Shipping\MarkShipmentDeliveredHandler;
use Orderflow\Application\Shipping\PrepareShipmentForOrder;
use Orderflow\Domain\Inventory\Event\StockReleased;
use Orderflow\Domain\Inventory\StockItem;
use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderCompleted;
use Orderflow\Domain\Order\Event\OrderConfirmed;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\Event\OrderShipped;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderStatus;
use Orderflow\Domain\Shipping\Event\ShipmentDelivered;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;
use Orderflow\Domain\Shipping\ShipmentStatus;
use PHPUnit\Framework\TestCase;
use Tests\Support\CollectingNotifier;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryOrderRepository;
use Tests\Support\InMemoryShipmentRepository;
use Tests\Support\InMemoryStatusLog;
use Tests\Support\InMemoryStockRepository;
use Tests\Support\NoTransaction;
use Tests\Support\RoutingEventBus;

/**
 * Wires every handler and listener together over the in-memory bus and
 * drives the whole fulfillment saga the way the wired application will
 * run it, minus the database.
 */
final class OrderFulfillmentFlowTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private InMemoryStockRepository $stock;

    private InMemoryShipmentRepository $shipments;

    private RoutingEventBus $bus;

    private PlaceOrderHandler $placeOrder;

    private ConfirmOrderPaymentHandler $confirmPayment;

    private CancelOrderHandler $cancelOrder;

    private DispatchShipmentHandler $dispatchShipment;

    private MarkShipmentDeliveredHandler $markDelivered;

    private InMemoryStatusLog $statusLog;

    private CollectingNotifier $notifier;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository;
        $this->stock = new InMemoryStockRepository;
        $this->shipments = new InMemoryShipmentRepository;
        $this->bus = new RoutingEventBus;
        $clock = new FixedClock;
        $tx = new NoTransaction;

        $this->statusLog = new InMemoryStatusLog;
        $recorder = new RecordOrderStatusChange($this->statusLog);

        // Subscribed first, matching the provider: projections before
        // process managers, or the depth-first dispatch logs cascaded
        // statuses ahead of their cause.
        foreach ([
            OrderPlaced::class,
            OrderConfirmed::class,
            OrderPaid::class,
            OrderShipped::class,
            OrderCompleted::class,
            OrderCancelled::class,
        ] as $event) {
            $this->bus->subscribe($event, $recorder);
        }

        $this->bus->subscribe(
            OrderPlaced::class,
            new ReserveStockForOrder($this->orders, $this->stock, $this->bus, $clock, $tx),
        );
        $this->bus->subscribe(
            OrderPaid::class,
            new PrepareShipmentForOrder($this->orders, $this->shipments, $this->bus, $clock, $tx),
        );
        $this->bus->subscribe(
            ShipmentDispatched::class,
            new MarkOrderShipped($this->orders, $this->bus, $clock, $tx),
        );
        $this->bus->subscribe(
            ShipmentDispatched::class,
            new CommitStockForOrder($this->orders, $this->stock, $this->bus, $clock, $tx),
        );
        $this->bus->subscribe(
            ShipmentDelivered::class,
            new CompleteOrder($this->orders, $this->bus, $clock, $tx),
        );
        $this->bus->subscribe(
            OrderCancelled::class,
            new ReleaseStockForOrder($this->stock, $this->bus, $clock, $tx),
        );

        $this->notifier = new CollectingNotifier;
        $notify = new NotifyOwnerOfOrderStatus($this->orders, $this->notifier);
        $this->bus->subscribe(OrderShipped::class, $notify);
        $this->bus->subscribe(OrderCancelled::class, $notify);

        $this->placeOrder = new PlaceOrderHandler($this->orders, $this->bus, $clock, $tx);
        $this->confirmPayment = new ConfirmOrderPaymentHandler($this->orders, $this->bus, $clock, $tx);
        $this->cancelOrder = new CancelOrderHandler($this->orders, $this->bus, $clock, $tx);
        $this->dispatchShipment = new DispatchShipmentHandler($this->shipments, $this->bus, $clock, $tx);
        $this->markDelivered = new MarkShipmentDeliveredHandler($this->shipments, $this->bus, $clock, $tx);
    }

    public function test_happy_path_from_placement_to_completion(): void
    {
        $this->stock->save(StockItem::register('KB-100', 10));

        $orderId = $this->place(2);

        self::assertSame(OrderStatus::Confirmed, $this->orderStatus($orderId));
        self::assertSame(2, $this->stock->bySku('KB-100')->reserved());

        ($this->confirmPayment)(new ConfirmOrderPayment($orderId, 'PAY-123', '7'));

        $shipment = $this->shipments->byOrderId($orderId);

        self::assertSame(ShipmentStatus::Preparing, $shipment->status());
        self::assertSame('Riyadh', $shipment->address->city);

        ($this->dispatchShipment)(new DispatchShipment($shipment->id->value, 'TRACK-9'));

        self::assertSame(OrderStatus::Shipped, $this->orderStatus($orderId));
        self::assertSame('TRACK-9', $this->orders->get(OrderId::fromString($orderId))->trackingNumber());
        self::assertSame(8, $this->stock->bySku('KB-100')->onHand());
        self::assertSame(0, $this->stock->bySku('KB-100')->reserved());

        ($this->markDelivered)(new MarkShipmentDelivered($shipment->id->value));

        self::assertSame(OrderStatus::Completed, $this->orderStatus($orderId));
        self::assertSame(ShipmentStatus::Delivered, $this->shipments->byOrderId($orderId)->status());

        self::assertSame(
            ['placed', 'confirmed', 'paid', 'shipped', 'completed'],
            array_map(
                static fn (TimelineEntry $entry): string => $entry->status,
                $this->statusLog->entriesFor($orderId),
            ),
        );

        self::assertCount(1, $this->notifier->sent);
        self::assertSame('order_shipped', $this->notifier->sent[0]['kind']);
        self::assertSame('7', $this->notifier->sent[0]['user_id']);
        self::assertSame('TRACK-9', $this->notifier->sent[0]['detail']);
    }

    public function test_auto_cancellation_notifies_the_owner(): void
    {
        $this->stock->save(StockItem::register('KB-100', 1));

        $orderId = $this->place(5);

        self::assertCount(1, $this->notifier->sent);
        self::assertSame('order_cancelled', $this->notifier->sent[0]['kind']);
        self::assertSame($orderId, $this->notifier->sent[0]['order_id']);
        self::assertStringContainsString('KB-100', $this->notifier->sent[0]['detail']);
    }

    public function test_the_timeline_captures_cancellation_details(): void
    {
        $this->stock->save(StockItem::register('KB-100', 1));

        $orderId = $this->place(5);

        $entries = $this->statusLog->entriesFor($orderId);

        self::assertSame(['placed', 'cancelled'], array_map(
            static fn (TimelineEntry $entry): string => $entry->status,
            $entries,
        ));
        self::assertStringContainsString('KB-100', (string) $entries[1]->detail);
    }

    public function test_insufficient_stock_cancels_immediately(): void
    {
        $this->stock->save(StockItem::register('KB-100', 1));

        $orderId = $this->place(5);

        self::assertSame(OrderStatus::Cancelled, $this->orderStatus($orderId));
        self::assertSame(0, $this->stock->bySku('KB-100')->reserved());
        self::assertSame(1, $this->stock->bySku('KB-100')->available());
    }

    public function test_cancelling_a_confirmed_order_releases_its_reservation(): void
    {
        $this->stock->save(StockItem::register('KB-100', 10));

        $orderId = $this->place(4);

        self::assertSame(4, $this->stock->bySku('KB-100')->reserved());

        ($this->cancelOrder)(new CancelOrder($orderId, 'customer changed their mind', '7'));

        self::assertSame(OrderStatus::Cancelled, $this->orderStatus($orderId));
        self::assertSame(0, $this->stock->bySku('KB-100')->reserved());
        self::assertSame(10, $this->stock->bySku('KB-100')->available());
    }

    public function test_commands_from_another_user_are_rejected(): void
    {
        $this->stock->save(StockItem::register('KB-100', 10));

        $orderId = $this->place(2);

        $this->expectException(OrderAccessDenied::class);

        ($this->confirmPayment)(new ConfirmOrderPayment($orderId, 'PAY-123', '99'));
    }

    public function test_cancelling_an_unconfirmed_order_touches_no_stock(): void
    {
        $orderId = $this->place(2);

        self::assertSame(OrderStatus::Cancelled, $this->orderStatus($orderId));
        self::assertSame(0, count($this->bus->publishedOfType(StockReleased::class)));
    }

    private function place(int $quantity): string
    {
        return ($this->placeOrder)(new PlaceOrder(
            '7',
            'customer@example.com',
            'King Fahd Rd',
            'Riyadh',
            'SA',
            'SAR',
            [['sku' => 'KB-100', 'quantity' => $quantity, 'unit_price' => 3000]],
        ));
    }

    private function orderStatus(string $orderId): OrderStatus
    {
        return $this->orders->get(OrderId::fromString($orderId))->status();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\Exception\UnexpectedOrderState;
use Orderflow\Domain\Order\Order;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderLine;
use Orderflow\Domain\Order\OrderStatus;
use Orderflow\Domain\Order\ShippingAddress;
use Orderflow\Domain\Shared\Money;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-03-01 09:00:00');
    }

    public function test_placing_an_order_records_the_event_with_totals(): void
    {
        $order = $this->placedOrder();

        self::assertSame(OrderStatus::Placed, $order->status());
        self::assertSame(11000, $order->total()->amount);

        $events = $order->releaseEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(OrderPlaced::class, $events[0]);
        self::assertSame(11000, $events[0]->totalAmount);
        self::assertSame([
            ['sku' => 'KB-100', 'quantity' => 2],
            ['sku' => 'MS-200', 'quantity' => 1],
        ], $events[0]->lines);
    }

    public function test_release_events_empties_the_buffer(): void
    {
        $order = $this->placedOrder();
        $order->releaseEvents();

        self::assertSame([], $order->releaseEvents());
    }

    public function test_rejects_empty_orders(): void
    {
        $this->expectException(\DomainException::class);

        Order::place(OrderId::generate(), 'a@b.com', '7', $this->address(), [], $this->now);
    }

    public function test_rejects_invalid_email(): void
    {
        $this->expectException(\DomainException::class);

        Order::place(OrderId::generate(), 'not-an-email', '7', $this->address(), [$this->line('KB-100', 1, 100)], $this->now);
    }

    public function test_rejects_mixed_currency_lines(): void
    {
        $this->expectException(\DomainException::class);

        Order::place(OrderId::generate(), 'a@b.com', '7', $this->address(), [
            new OrderLine('KB-100', 1, Money::fromMinorUnits(100, 'SAR')),
            new OrderLine('MS-200', 1, Money::fromMinorUnits(100, 'USD')),
        ], $this->now);
    }

    public function test_happy_path_lifecycle(): void
    {
        $order = $this->placedOrder();

        $order->confirm($this->now);
        $order->markPaid('PAY-123', $this->now);
        $order->markShipped('TRACK-9', $this->now);
        $order->complete($this->now);

        self::assertSame(OrderStatus::Completed, $order->status());
        self::assertSame('PAY-123', $order->paymentReference());
        self::assertSame('TRACK-9', $order->trackingNumber());
    }

    public function test_payment_before_confirmation_is_rejected(): void
    {
        $order = $this->placedOrder();

        $this->expectException(UnexpectedOrderState::class);

        $order->markPaid('PAY-123', $this->now);
    }

    public function test_completed_orders_cannot_be_cancelled(): void
    {
        $order = $this->placedOrder();
        $order->confirm($this->now);
        $order->markPaid('PAY-123', $this->now);
        $order->markShipped('TRACK-9', $this->now);
        $order->complete($this->now);

        $this->expectException(UnexpectedOrderState::class);

        $order->cancel('changed my mind', $this->now);
    }

    public function test_cancelling_before_confirmation_reports_no_reservation(): void
    {
        $order = $this->placedOrder();
        $order->releaseEvents();

        $order->cancel('out of budget', $this->now);

        $events = $order->releaseEvents();

        self::assertInstanceOf(OrderCancelled::class, $events[0]);
        self::assertFalse($events[0]->stockWasReserved);
    }

    public function test_cancelling_after_confirmation_reports_the_reservation(): void
    {
        $order = $this->placedOrder();
        $order->confirm($this->now);
        $order->releaseEvents();

        $order->cancel('payment timed out', $this->now);

        $events = $order->releaseEvents();

        self::assertInstanceOf(OrderCancelled::class, $events[0]);
        self::assertTrue($events[0]->stockWasReserved);
    }

    public function test_paid_event_carries_the_reference(): void
    {
        $order = $this->placedOrder();
        $order->confirm($this->now);
        $order->releaseEvents();

        $order->markPaid('PAY-777', $this->now);

        $events = $order->releaseEvents();

        self::assertInstanceOf(OrderPaid::class, $events[0]);
        self::assertSame('PAY-777', $events[0]->paymentReference);
    }

    public function test_rejects_blank_placed_by(): void
    {
        $this->expectException(\DomainException::class);

        Order::place(OrderId::generate(), 'a@b.com', '  ', $this->address(), [$this->line('KB-100', 1, 100)], $this->now);
    }

    public function test_remembers_who_placed_it(): void
    {
        self::assertSame('7', $this->placedOrder()->placedBy);
    }

    private function placedOrder(): Order
    {
        return Order::place(OrderId::generate(), 'customer@example.com', '7', $this->address(), [
            $this->line('KB-100', 2, 3000),
            $this->line('MS-200', 1, 5000),
        ], $this->now);
    }

    private function address(): ShippingAddress
    {
        return new ShippingAddress('King Fahd Rd', 'Riyadh', 'SA');
    }

    private function line(string $sku, int $quantity, int $unitPrice): OrderLine
    {
        return new OrderLine($sku, $quantity, Money::fromMinorUnits($unitPrice, 'SAR'));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use Orderflow\Domain\Shipping\DeliveryAddress;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;
use Orderflow\Domain\Shipping\Exception\UnexpectedShipmentState;
use Orderflow\Domain\Shipping\Shipment;
use Orderflow\Domain\Shipping\ShipmentId;
use Orderflow\Domain\Shipping\ShipmentStatus;
use PHPUnit\Framework\TestCase;

final class ShipmentTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-03-01 09:00:00');
    }

    public function test_lifecycle(): void
    {
        $shipment = $this->preparedShipment();

        $shipment->dispatch('TRACK-42', $this->now);

        self::assertSame(ShipmentStatus::Dispatched, $shipment->status());
        self::assertSame('TRACK-42', $shipment->trackingNumber());

        $shipment->markDelivered($this->now);

        self::assertSame(ShipmentStatus::Delivered, $shipment->status());
    }

    public function test_dispatch_event_carries_order_and_tracking(): void
    {
        $shipment = $this->preparedShipment();
        $shipment->releaseEvents();

        $shipment->dispatch('TRACK-42', $this->now);

        $events = $shipment->releaseEvents();

        self::assertInstanceOf(ShipmentDispatched::class, $events[0]);
        self::assertSame('order-1', $events[0]->orderId);
        self::assertSame('TRACK-42', $events[0]->trackingNumber);
    }

    public function test_cannot_deliver_before_dispatch(): void
    {
        $shipment = $this->preparedShipment();

        $this->expectException(UnexpectedShipmentState::class);

        $shipment->markDelivered($this->now);
    }

    public function test_rejects_blank_tracking_number(): void
    {
        $shipment = $this->preparedShipment();

        $this->expectException(\DomainException::class);

        $shipment->dispatch('  ', $this->now);
    }

    public function test_rejects_invalid_country_code(): void
    {
        $this->expectException(\DomainException::class);

        new DeliveryAddress('King Fahd Rd', 'Riyadh', 'KSA');
    }

    private function preparedShipment(): Shipment
    {
        return Shipment::prepare(
            ShipmentId::generate(),
            'order-1',
            new DeliveryAddress('King Fahd Rd', 'Riyadh', 'SA'),
            $this->now,
        );
    }
}

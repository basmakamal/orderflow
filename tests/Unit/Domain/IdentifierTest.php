<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Shipping\ShipmentId;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    public function test_generates_valid_uuids(): void
    {
        $id = OrderId::generate();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $id->value,
        );
    }

    public function test_round_trips_through_string(): void
    {
        $id = OrderId::generate();

        self::assertTrue($id->equals(OrderId::fromString((string) $id)));
    }

    public function test_rejects_malformed_input(): void
    {
        $this->expectException(\DomainException::class);

        OrderId::fromString('not-a-uuid');
    }

    public function test_generated_ids_are_unique(): void
    {
        self::assertNotSame(ShipmentId::generate()->value, ShipmentId::generate()->value);
    }
}

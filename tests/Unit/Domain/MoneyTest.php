<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use Orderflow\Domain\Shared\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_add_and_multiply(): void
    {
        $price = Money::fromMinorUnits(2500, 'SAR');

        self::assertSame(7500, $price->multiply(3)->amount);
        self::assertSame(5000, $price->add(Money::fromMinorUnits(2500, 'SAR'))->amount);
    }

    public function test_rejects_mixed_currencies(): void
    {
        $this->expectException(\DomainException::class);

        Money::fromMinorUnits(100, 'SAR')->add(Money::fromMinorUnits(100, 'USD'));
    }

    public function test_rejects_negative_amounts(): void
    {
        $this->expectException(\DomainException::class);

        Money::fromMinorUnits(-1, 'SAR');
    }

    public function test_rejects_malformed_currency(): void
    {
        $this->expectException(\DomainException::class);

        Money::fromMinorUnits(100, 'sar');
    }

    public function test_equality(): void
    {
        self::assertTrue(Money::fromMinorUnits(100, 'SAR')->equals(Money::fromMinorUnits(100, 'SAR')));
        self::assertFalse(Money::fromMinorUnits(100, 'SAR')->equals(Money::fromMinorUnits(100, 'USD')));
    }
}

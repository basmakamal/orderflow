<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shared;

final class Money
{
    private function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {
        if ($amount < 0) {
            throw new \DomainException('Money amount cannot be negative');
        }

        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new \DomainException('Currency must be a 3-letter ISO code, got "' . $currency . '"');
        }
    }

    public static function fromMinorUnits(int $amount, string $currency): self
    {
        return new self($amount, $currency);
    }

    public static function zero(string $currency): self
    {
        return new self(0, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw new \DomainException('Cannot multiply money by a negative factor');
        }

        return new self($this->amount * $factor, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \DomainException(
                sprintf('Currency mismatch: %s vs %s', $this->currency, $other->currency),
            );
        }
    }
}

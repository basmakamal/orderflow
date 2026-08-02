<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Application\Port\Clock;

final class FixedClock implements Clock
{
    public function __construct(
        private readonly \DateTimeImmutable $now = new \DateTimeImmutable('2026-03-01 09:00:00'),
    ) {}

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}

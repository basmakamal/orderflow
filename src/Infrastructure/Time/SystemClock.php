<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Time;

use Orderflow\Application\Port\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable;
    }
}

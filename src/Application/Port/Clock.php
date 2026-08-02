<?php

declare(strict_types=1);

namespace Orderflow\Application\Port;

interface Clock
{
    public function now(): \DateTimeImmutable;
}

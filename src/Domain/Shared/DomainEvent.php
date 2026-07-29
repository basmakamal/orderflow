<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shared;

interface DomainEvent
{
    public function aggregateId(): string;

    public function occurredAt(): \DateTimeImmutable;
}

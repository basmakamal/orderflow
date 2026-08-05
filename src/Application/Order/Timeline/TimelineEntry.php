<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Timeline;

final class TimelineEntry
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $detail,
        public readonly string $occurredAt,
    ) {}

    /**
     * @return array{status: string, detail: string|null, occurred_at: string}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'detail' => $this->detail,
            'occurred_at' => $this->occurredAt,
        ];
    }
}

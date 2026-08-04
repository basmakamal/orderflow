<?php

declare(strict_types=1);

namespace Orderflow\Application\Order;

final class ConfirmOrderPayment
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $paymentReference,
        public readonly string $actingUserId,
    ) {}
}
